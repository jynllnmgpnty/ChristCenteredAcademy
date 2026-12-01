@extends('layouts.dashboard')

@section('title', 'Class Schedule - ' . ($student->full_name ?? 'Student'))
@section('page_title', 'Class Schedule')

@section('content')
@php
    $selectedYearName = $selectedSchoolYear?->name ?? '2024–2025';
    $studentGrade = $student?->grade_level ?? 'Grade 4';
    $studentSection = $student?->section ?? 'Regular';
    $hasSchedules = $schedules->isNotEmpty();
@endphp

<style>
    /* ==========================================================================
       CCA CLASS SCHEDULE STYLES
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

    .student-grade-badge {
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
        gap: 14px;
        flex-wrap: wrap;
    }

    .schedule-control-field {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .control-label {
        font-size: 0.8rem;
        font-weight: 800;
        color: var(--cca-navy);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .academic-year-select {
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

    .academic-year-select:hover,
    .academic-year-select:focus {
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

    /* Week Navigation Controls */
    .week-nav-container {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 24px;
        padding: 3px 6px;
        flex-wrap: wrap;
    }

    .week-nav-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .week-nav-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: var(--cca-navy);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .week-nav-btn:hover {
        background: var(--cca-navy-light);
        color: var(--cca-red);
    }

    .week-today-btn {
        padding: 5px 14px;
        font-size: 0.8rem;
        font-weight: 800;
        color: var(--cca-navy);
        background: transparent;
        border: none;
        border-radius: 16px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .week-today-btn:hover {
        background: var(--cca-navy);
        color: #ffde1b;
    }

    .week-range-indicator {
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--cca-navy);
        padding: 0 8px;
        white-space: nowrap;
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

    /* Timetable Grid Container */
    .timetable-wrapper {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .timetable-scroll-area {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        position: relative;
    }

    .timetable-grid {
        width: 100%;
        min-width: 900px;
        border-collapse: separate;
        border-spacing: 0;
    }

    /* Header Columns */
    .timetable-grid th {
        background: var(--cca-navy);
        color: #ffffff;
        padding: 14px 12px;
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        text-align: center;
        border-right: 1px solid rgba(255, 255, 255, 0.12);
        vertical-align: middle;
    }

    .timetable-grid th:first-child {
        width: 140px;
        min-width: 140px;
        text-align: center;
        background: var(--cca-navy-dark);
        border-right: 2px solid rgba(255, 255, 255, 0.18);
    }

    .timetable-grid th:last-child {
        border-right: none;
    }

    .th-day-title {
        display: block;
        font-size: 0.84rem;
        font-weight: 800;
        letter-spacing: 0.05em;
    }

    .th-day-date {
        display: block;
        font-size: 0.72rem;
        color: #ffde1b;
        font-weight: 700;
        margin-top: 2px;
        text-transform: none;
        letter-spacing: normal;
    }

    /* Current Day Highlight */
    .timetable-grid th.col-today {
        background: #030443;
        border-bottom: 3px solid #ffde1b;
    }

    .timetable-grid th.col-today .th-day-title {
        color: #ffde1b;
    }

    .timetable-grid td.col-today {
        background: rgba(255, 222, 27, 0.04);
        border-left: 2px solid rgba(255, 222, 27, 0.5) !important;
        border-right: 2px solid rgba(255, 222, 27, 0.5) !important;
    }

    /* Row Structure */
    .timetable-grid td {
        padding: 10px;
        border-bottom: 1px solid #f1f5f9;
        border-right: 1px solid #f1f5f9;
        vertical-align: top;
        height: 100px;
        transition: background-color 0.2s ease;
    }

    .timetable-grid td:last-child {
        border-right: none;
    }

    .timetable-grid tr:last-child td {
        border-bottom: none;
    }

    .timetable-grid td.time-col {
        background: #fafbfd;
        border-right: 1.5px solid var(--cca-border);
        text-align: center;
        vertical-align: middle;
        font-weight: 800;
        font-size: 0.8rem;
        color: var(--cca-navy);
        padding: 8px 12px;
        white-space: nowrap;
    }

    /* Lunch Break Row */
    .lunch-break-row td {
        background: #f8fafc;
        height: 52px;
        vertical-align: middle;
    }

    .lunch-break-banner {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 6px 14px;
        background: rgba(100, 116, 139, 0.08);
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    /* Scheduled Class Card */
    .class-card {
        border-radius: 12px;
        padding: 10px 12px;
        margin-bottom: 6px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        text-align: left;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
    }

    .class-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.12);
        border-color: var(--cca-navy);
    }

    .class-card:active {
        transform: translateY(0);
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

    .card-subject {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-weight: 800;
        font-size: 0.88rem;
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
        font-size: 0.77rem;
        color: #334155;
        font-weight: 600;
        margin-bottom: 3px;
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
        font-size: 0.72rem;
        font-weight: 800;
        color: #07095a;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid rgba(7, 9, 90, 0.15);
        border-radius: 12px;
        padding: 2px 7px;
        margin-top: 4px;
    }

    /* Mobile Day View (Visible < 768px) */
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

    .mobile-day-date {
        font-size: 0.78rem;
        color: #ffde1b;
        font-weight: 700;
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
        cursor: pointer;
    }

    .cca-list-table tr:last-child td {
        border-bottom: none;
    }

    .list-subject-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: rgba(7, 9, 90, 0.07);
        color: var(--cca-navy);
        border: 1px solid rgba(7, 9, 90, 0.15);
        border-radius: 20px;
        padding: 5px 12px;
        font-weight: 800;
        font-size: 0.85rem;
    }

    .list-day-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        color: #334155;
        border-radius: 12px;
        padding: 3px 10px;
        font-weight: 700;
        font-size: 0.78rem;
    }

    .teacher-avatar-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--cca-navy);
        color: #ffde1b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 800;
        flex-shrink: 0;
        border: 1.5px solid #ffde1b;
        overflow: hidden;
    }
    .teacher-avatar-circle img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }

    /* Empty State Card */
    .empty-schedule-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px dashed var(--cca-border-strong);
        padding: 56px 24px;
        text-align: center;
        margin-bottom: 24px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
    }

    .empty-schedule-icon {
        width: 64px;
        height: 64px;
        background: rgba(7, 9, 90, 0.06);
        color: var(--cca-navy);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .empty-schedule-title {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--cca-navy);
        margin: 0 0 8px 0;
    }

    .empty-schedule-desc {
        color: var(--cca-text-muted);
        font-size: 0.9rem;
        max-width: 480px;
        margin: 0 auto;
        line-height: 1.5;
    }

    /* Loading Overlay & Skeleton */
    .schedule-loading-overlay {
        display: none;
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(4px);
        z-index: 10;
        align-items: center;
        justify-content: center;
        border-radius: 16px;
    }

    .schedule-spinner {
        width: 40px;
        height: 40px;
        border: 4px solid rgba(7, 9, 90, 0.15);
        border-top-color: var(--cca-navy);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Modal Styling */
    .cca-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(3, 4, 67, 0.55);
        backdrop-filter: blur(5px);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .cca-modal-backdrop.active {
        display: flex;
    }

    .cca-modal-box {
        background: #ffffff;
        border-radius: 20px;
        width: 100%;
        max-width: 520px;
        box-shadow: 0 20px 50px rgba(7, 9, 90, 0.25);
        border: 2px solid var(--cca-navy);
        overflow: hidden;
        animation: modalFadeIn 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    @keyframes modalFadeIn {
        from {
            opacity: 0;
            transform: scale(0.95) translateY(-10px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .cca-modal-header {
        background: var(--cca-navy);
        color: #ffffff;
        padding: 18px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid var(--cca-yellow);
    }

    .cca-modal-title {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.15rem;
        font-weight: 800;
        margin: 0;
        color: #ffffff;
    }

    .cca-modal-close-btn {
        background: transparent;
        border: none;
        color: #ffffff;
        cursor: pointer;
        padding: 4px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease;
    }

    .cca-modal-close-btn:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .cca-modal-body {
        padding: 24px;
    }

    .modal-detail-row {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
    }

    .modal-detail-row:last-child {
        border-bottom: none;
    }

    .modal-detail-label {
        width: 130px;
        font-weight: 800;
        color: var(--cca-navy);
        text-transform: uppercase;
        font-size: 0.78rem;
        letter-spacing: 0.04em;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .modal-detail-value {
        flex: 1;
        font-weight: 600;
        color: #1e293b;
    }

    .modal-readonly-notice {
        margin-top: 18px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.78rem;
        color: var(--cca-text-muted);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cca-modal-footer {
        padding: 14px 24px;
        background: #fafbfd;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: flex-end;
    }

    .btn-modal-close {
        background: var(--cca-navy);
        color: #ffffff;
        border: none;
        border-radius: 20px;
        padding: 8px 20px;
        font-size: 0.84rem;
        font-weight: 800;
        cursor: pointer;
        transition: background 0.2s ease;
    }

    .btn-modal-close:hover {
        background: var(--cca-navy-dark);
    }

    /* Print Header (Visible strictly in Print) */
    .print-schedule-header {
        display: none;
    }

    /* ==========================================================================
       MEDIA QUERIES (RESPONSIVE)
       ========================================================================== */
    @media (max-width: 1023px) {
        .timetable-wrapper {
            position: relative;
        }
        .schedule-controls-card {
            flex-direction: column;
            align-items: stretch;
            gap: 14px;
        }
        .controls-left-group,
        .controls-right-group {
            width: 100%;
            justify-content: space-between;
        }
        .week-nav-container {
            flex: 1;
            justify-content: space-between;
        }
    }

    @media (max-width: 768px) {
        .timetable-wrapper {
            display: none; /* Hide wide timetable on mobile */
        }
        .mobile-schedule-container {
            display: block; /* Show mobile stacked day view */
        }
        .schedule-controls-card {
            padding: 14px 16px;
            gap: 12px;
            border-radius: 14px;
            border-left-width: 4px;
        }
        .controls-left-group {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            width: 100%;
        }
        .schedule-control-field {
            width: 100%;
            justify-content: space-between;
        }
        .schedule-control-field.field-academic-year .academic-year-select {
            flex: 1;
            min-width: 0;
        }
        .schedule-control-field.field-schedule-view .view-segmented-control {
            flex: 1;
            display: flex;
        }
        .view-segmented-control .view-toggle-btn {
            flex: 1;
            justify-content: center;
        }
        .controls-right-group {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            width: 100%;
        }
        .week-nav-container {
            width: 100%;
            justify-content: space-between;
            padding: 4px 8px;
            border-radius: 16px;
        }
        .btn-print-schedule {
            display: inline-flex;
            justify-content: center;
            width: 100%;
            padding: 8px 16px;
        }
    }

    @media (max-width: 480px) {
        .schedule-controls-card {
            padding: 12px 10px;
            gap: 10px;
            margin-bottom: 16px;
        }
        .control-label {
            font-size: 0.74rem;
        }
        .schedule-control-field {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }
        .schedule-control-field.field-academic-year .academic-year-select,
        .schedule-control-field.field-schedule-view .view-segmented-control {
            width: 100%;
        }
        .academic-year-select {
            font-size: 0.8rem;
            padding: 6px 12px;
            width: 100%;
        }
        .view-segmented-control {
            padding: 3px;
        }
        .view-toggle-btn {
            padding: 6px 10px;
            font-size: 0.78rem;
        }
        .week-nav-container {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 14px;
        }
        .week-nav-btn-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }
        .week-nav-btn {
            width: 32px;
            height: 32px;
            background: rgba(7, 9, 90, 0.05);
        }
        .week-today-btn {
            padding: 5px 16px;
            font-size: 0.76rem;
            background: rgba(7, 9, 90, 0.05);
        }
        .week-range-indicator {
            font-size: 0.78rem;
            text-align: center;
            width: 100%;
            padding: 6px 8px;
            background: #f8fafc;
            border-radius: 8px;
            white-space: normal;
            word-break: break-word;
        }
        .btn-print-schedule {
            font-size: 0.78rem;
            padding: 7px 12px;
        }
    }

    /* ==========================================================================
       PRINT SPECIFIC STYLES
       ========================================================================== */
    @media print {
        @page {
            size: landscape;
            margin: 8mm;
        }

        /* Hide all non-schedule UI elements */
        .portal-bnav,
        .portal-scrim,
        .portal-sheet,
        .portal-bottom-nav,
        .cca-public-bnav,
        .cca-public-scrim,
        .cca-public-sheet,
        .bottom-nav,
        .sidebar,
        .sidebar-overlay,
        .dashboard-header,
        .topbar,
        .portal-back-btn,
        .schedule-controls-card,
        .dashboard-footer,
        .cca-chatbot-float,
        .chatbot-toggle,
        .chatbot-wrapper,
        #chatbot-wrapper,
        .chatbot-window,
        .cca-modal-backdrop,
        .no-print,
        #mobile-toggle-btn,
        #global-loader,
        .global-loader {
            display: none !important;
            visibility: hidden !important;
        }

        body, .dashboard-layout, .main-content, .page-content, .dashboard-content-shell {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            min-height: auto !important;
            overflow: visible !important;
        }

        /* Show Print Header */
        .print-schedule-header {
            display: block !important;
            text-align: center;
            border-bottom: 2px solid #07095a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .print-school-title {
            font-size: 1.15rem;
            font-weight: 900;
            color: #07095a;
            margin: 0 0 4px 0;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .print-doc-title {
            font-size: 1rem;
            font-weight: 800;
            color: #cf0707;
            margin: 0 0 10px 0;
            text-transform: uppercase;
        }

        .print-meta-grid {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            font-weight: 700;
            color: #1e293b;
            padding: 0 10px;
        }

        /* Show full Timetable in print */
        .timetable-wrapper {
            display: block !important;
            width: 100% !important;
            border: 1px solid #07095a !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        .timetable-scroll-area {
            overflow: visible !important;
        }

        .mobile-schedule-container {
            display: none !important;
        }

        .list-view-container {
            display: none !important;
        }

        .timetable-grid {
            min-width: 0 !important;
            table-layout: fixed !important;
            min-width: 100% !important;
            width: 100% !important;
        }

        .timetable-grid th:first-child {
            width: 92px !important;
            min-width: 92px !important;
        }

        .timetable-grid th {
            background: #07095a !important;
            color: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            padding: 8px 4px !important;
            font-size: 0.72rem !important;
        }

        .timetable-grid td {
            height: 70px !important;
            padding: 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .class-card {
            box-shadow: none !important;
            border: 1px solid #94a3b8 !important;
            padding: 6px !important;
            break-inside: avoid;
        }

        .card-subject {
            font-size: 0.78rem !important;
        }

        .card-meta-line {
            font-size: 0.7rem !important;
        }
    }
</style>

{{-- Print Header (Shown only when printing) --}}
<div class="print-schedule-header">
    <div style="display:flex; align-items:center; justify-content:center; gap:16px; margin-bottom:8px;">
        <img src="{{ asset('images/logo1.png') }}" alt="CCA Crest" style="width:60px; height:60px; object-fit:contain;">
        <div>
            <h1 class="print-school-title" style="margin:0;">CHRIST CENTERED ACADEMY OF LIPA CITY INC.</h1>
            <div style="font-size:0.8rem; color:#475569; font-weight:600;">Purok 1, Inosluban, Lipa City, Batangas &bull; School ID: 427030 &bull; Tel: (043) 404-9927</div>
        </div>
    </div>
    <h2 class="print-doc-title">OFFICIAL STUDENT CLASS SCHEDULE</h2>
    <div class="print-meta-grid">
        <div><strong>Student:</strong> {{ $student->full_name ?? ($student->user?->name ?? 'Student') }}</div>
        <div><strong>Grade Level:</strong> {{ $studentGrade }}</div>
        <div><strong>Section:</strong> {{ $studentSection }}</div>
        <div><strong>Academic Year:</strong> {{ $selectedYearName }}</div>
    </div>
</div>

{{-- Top Back to Dashboard Button --}}
<div class="no-print" style="margin-bottom: 14px;">
    <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Dashboard</span>
    </a>
</div>

{{-- Page Title & Student Grade Level Area --}}
<div class="schedule-header-wrap no-print">
    <div class="schedule-title-area">
        <h3>Class Schedule</h3>
        <p>View your weekly class schedule and assigned subjects.</p>
    </div>
    
    @if($student)
    <div class="student-grade-badge">
        <i data-lucide="school" style="width:16px;height:16px; color:#cf0707;"></i>
        <span>{{ $studentGrade }}</span>
    </div>
    @endif
</div>

{{-- Schedule Controls Bar --}}
<div class="schedule-controls-card no-print">
    {{-- Left: Academic Year Filter & View Switcher --}}
    <div class="controls-left-group">
        <div class="schedule-control-field field-academic-year">
            <label for="academic-year-select" class="control-label">Academic Year:</label>
            <select id="academic-year-select" class="academic-year-select" onchange="handleAcademicYearChange(this.value)">
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ (int)$selectedSchoolYear?->id === $sy->id ? 'selected' : '' }}>
                        {{ $sy->name }}{{ $sy->is_current ? ' (Current)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="schedule-control-field field-schedule-view">
            <span class="control-label">View:</span>
            <div class="view-segmented-control" role="tablist">
                <button type="button" id="toggle-view-weekly" class="view-toggle-btn active" onclick="switchScheduleView('weekly')">
                    <i data-lucide="calendar" style="width:14px;height:14px;"></i>
                    <span>Weekly</span>
                </button>
                <button type="button" id="toggle-view-list" class="view-toggle-btn" onclick="switchScheduleView('list')">
                    <i data-lucide="list" style="width:14px;height:14px;"></i>
                    <span>List</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Right: Week Navigator & Print Action --}}
    <div class="controls-right-group">
        <div class="week-nav-container">
            <div class="week-nav-btn-group">
                <button type="button" class="week-nav-btn" onclick="navigateWeek(-1)" title="Previous Week" aria-label="Previous Week">
                    <i data-lucide="chevron-left" style="width:16px;height:16px;"></i>
                </button>
                <button type="button" class="week-today-btn" onclick="goToTodayWeek()" title="Go to Current Day">
                    Today
                </button>
                <button type="button" class="week-nav-btn" onclick="navigateWeek(1)" title="Next Week" aria-label="Next Week">
                    <i data-lucide="chevron-right" style="width:16px;height:16px;"></i>
                </button>
            </div>
            <span id="week-date-range" class="week-range-indicator">
                {{-- Populated dynamically via JavaScript --}}
                Loading week...
            </span>
        </div>

        <button type="button" class="btn-print-schedule" onclick="window.print()" title="Print Class Schedule">
            <i data-lucide="printer" style="width:15px;height:15px; color:#cf0707;"></i>
            <span class="print-btn-text">Print Schedule</span>
        </button>
    </div>
</div>

{{-- Error Banner (if async fetch fails) --}}
<div id="schedule-error-alert" style="display: none; background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; align-items: center; justify-content: space-between;">
    <div style="display: flex; align-items: center; gap: 10px; color: #991b1b; font-size: 0.88rem; font-weight: 700;">
        <i data-lucide="alert-triangle" style="width: 20px; height: 20px; color: #cf0707;"></i>
        <span>Unable to load your class schedule.</span>
    </div>
    <button type="button" onclick="reloadCurrentSchedule()" style="background: #cf0707; color: white; border: none; border-radius: 16px; padding: 6px 14px; font-size: 0.8rem; font-weight: 800; cursor: pointer;">
        Try Again
    </button>
</div>

@if($hasSchedules)
    {{-- =========================================================================
         1. WEEKLY SCHEDULE TIMETABLE VIEW (DEFAULT)
         ========================================================================= --}}
    <div id="weekly-view-section">
        <div class="timetable-wrapper">
            <div class="timetable-scroll-area">
                <table class="timetable-grid" id="desktop-timetable">
                    <thead>
                        <tr>
                            <th>TIME</th>
                            <th id="th-Monday" data-day="Monday">
                                <span class="th-day-title">MONDAY</span>
                                <span class="th-day-date" id="date-th-Monday"></span>
                            </th>
                            <th id="th-Tuesday" data-day="Tuesday">
                                <span class="th-day-title">TUESDAY</span>
                                <span class="th-day-date" id="date-th-Tuesday"></span>
                            </th>
                            <th id="th-Wednesday" data-day="Wednesday">
                                <span class="th-day-title">WEDNESDAY</span>
                                <span class="th-day-date" id="date-th-Wednesday"></span>
                            </th>
                            <th id="th-Thursday" data-day="Thursday">
                                <span class="th-day-title">THURSDAY</span>
                                <span class="th-day-date" id="date-th-Thursday"></span>
                            </th>
                            <th id="th-Friday" data-day="Friday">
                                <span class="th-day-title">FRIDAY</span>
                                <span class="th-day-date" id="date-th-Friday"></span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($timeSlots as $slot)
                        <tr class="{{ $slot['is_break'] ? 'lunch-break-row' : '' }}">
                            <td class="time-col">
                                {{ $slot['label'] }}
                            </td>

                            @foreach($daysOfWeek as $day)
                            @php
                                $matchedClasses = $schedulesGrid[$slot['start']][$day] ?? collect();
                            @endphp
                            <td class="day-slot-cell" data-day="{{ $day }}" data-slot="{{ $slot['start'] }}">
                                @if($slot['is_break'] && $matchedClasses->isEmpty())
                                    <div class="lunch-break-banner">
                                        <i data-lucide="coffee" style="width:13px;height:13px;"></i>
                                        <span>Lunch Break</span>
                                    </div>
                                @else
                                    @foreach($matchedClasses as $classItem)
                                    @php
                                        $theme = $classItem->color_theme['name'] ?? 'navy';
                                        $subjName = $classItem->subjectAssignment?->subject?->name ?? 'Subject';
                                        $teacherName = $classItem->subjectAssignment?->teacher?->name ?? 'TBA';
                                        $room = $classItem->room ?? 'Room 201';
                                        $timeFormatted = $classItem->formatted_time;
                                    @endphp
                                    <div class="class-card theme-{{ $theme }}"
                                         role="button"
                                         tabindex="0"
                                         onclick="openSubjectModal(@js([
                                             'subject' => $subjName,
                                             'teacher' => $teacherName,
                                             'day' => $day,
                                             'time' => $timeFormatted,
                                             'room' => $room,
                                             'grade' => $studentGrade,
                                             'section' => $studentSection,
                                             'school_year' => $selectedYearName,
                                         ]))"
                                         onkeydown="if(event.key === 'Enter') this.click();"
                                         title="Click to view subject details">
                                        <div class="card-subject">{{ $subjName }}</div>
                                        <div class="card-meta-line">
                                            <i data-lucide="user"></i>
                                            <span>{{ $teacherName }}</span>
                                        </div>
                                        <div class="card-meta-line">
                                            <i data-lucide="map-pin"></i>
                                            <span>{{ $room }}</span>
                                        </div>
                                        <span class="card-time-pill">{{ $timeFormatted }}</span>
                                    </div>
                                    @endforeach
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Responsive Day-by-Day View (< 768px) --}}
        <div class="mobile-schedule-container" id="mobile-schedule-cards">
            @foreach($daysOfWeek as $day)
            @php
                $dayClasses = $schedulesByDay[$day] ?? collect();
            @endphp
            <div class="mobile-day-card" id="mobile-day-{{ $day }}" data-day="{{ $day }}">
                <div class="mobile-day-header">
                    <div class="mobile-day-title">
                        <i data-lucide="calendar-check" style="width:16px;height:16px;color:#ffde1b;"></i>
                        <span>{{ strtoupper($day) }}</span>
                    </div>
                    <span class="mobile-day-date" id="mobile-date-{{ $day }}"></span>
                </div>
                <div class="mobile-day-body">
                    @if($dayClasses->isEmpty())
                        <div class="mobile-empty-day">
                            No classes scheduled for {{ $day }}.
                        </div>
                    @else
                        @foreach($dayClasses as $mClass)
                        @php
                            $mTheme = $mClass->color_theme['name'] ?? 'navy';
                            $mSubj = $mClass->subjectAssignment?->subject?->name ?? 'Subject';
                            $mTeacher = $mClass->subjectAssignment?->teacher?->name ?? 'TBA';
                            $mRoom = $mClass->room ?? 'Room 201';
                            $mTime = $mClass->formatted_time;
                        @endphp
                        <div class="class-card theme-{{ $mTheme }}"
                             onclick="openSubjectModal(@js([
                                 'subject' => $mSubj,
                                 'teacher' => $mTeacher,
                                 'day' => $day,
                                 'time' => $mTime,
                                 'room' => $mRoom,
                                 'grade' => $studentGrade,
                                 'section' => $studentSection,
                                 'school_year' => $selectedYearName,
                             ]))">
                            <div class="card-subject">{{ $mSubj }}</div>
                            <div class="card-meta-line">
                                <i data-lucide="user"></i>
                                <span>{{ $mTeacher }}</span>
                            </div>
                            <div class="card-meta-line">
                                <i data-lucide="map-pin"></i>
                                <span>{{ $mRoom }}</span>
                            </div>
                            <span class="card-time-pill">{{ $mTime }}</span>
                        </div>
                        @endforeach
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- =========================================================================
         2. LIST VIEW
         ========================================================================= --}}
    <div id="list-view-section" class="list-view-container">
        <div class="schedule-table-wrap">
            <div class="desktop-table-view">
                <table class="cca-list-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>SUBJECT</th>
                            <th>TEACHER</th>
                            <th>DAY</th>
                            <th>TIME</th>
                            <th>ROOM</th>
                            <th>ACADEMIC YEAR</th>
                        </tr>
                    </thead>
                    <tbody id="list-table-body">
                        @foreach($schedules as $index => $item)
                        @php
                            $listSubj = $item->subjectAssignment?->subject?->name ?? 'Subject';
                            $teacherUser = $item->subjectAssignment?->teacher;
                            $listTeacher = $teacherUser?->name ?? 'TBA';
                            $teacherAvatar = $teacherUser?->avatar_url;
                            $listRoom = $item->room ?? 'Room 201';
                            $listTime = $item->formatted_time;
                            $listSY = $item->subjectAssignment?->schoolYear?->name ?? $selectedYearName;
                        @endphp
                        <tr onclick="openSubjectModal(@js([
                                'subject' => $listSubj,
                                'teacher' => $listTeacher,
                                'day' => $item->day_of_week,
                                'time' => $listTime,
                                'room' => $listRoom,
                                'grade' => $studentGrade,
                                'section' => $studentSection,
                                'school_year' => $listSY,
                            ]))" title="Click to view details">
                            <td style="color: #94a3b8; font-weight: 800;">{{ $index + 1 }}</td>
                            <td>
                                <span class="list-subject-pill">
                                    <i data-lucide="book-open" style="width:14px;height:14px; color:#cf0707;"></i>
                                    {{ $listSubj }}
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="teacher-avatar-circle">
                                        @if($teacherAvatar)
                                            <img src="{{ $teacherAvatar }}" alt="{{ $listTeacher }}">
                                        @else
                                            {{ strtoupper(substr($listTeacher, 0, 1)) }}
                                        @endif
                                    </div>
                                    <span style="font-weight: 700; color: #07095a;">{{ $listTeacher }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="list-day-badge">
                                    <i data-lucide="calendar" style="width:12px;height:12px;color:#cf0707;"></i>
                                    {{ $item->day_of_week }}
                                </span>
                            </td>
                            <td>
                                <span style="font-size: 0.84rem; font-weight: 800; color: #07095a;">{{ $listTime }}</span>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 6px; font-weight: 700; font-size: 0.84rem; color: #475569;">
                                    <i data-lucide="map-pin" style="width:13px;height:13px;color:#b45309;"></i>
                                    <span>{{ $listRoom }}</span>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 0.82rem; font-weight: 700; color: #64748b;">{{ $listSY }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view" style="padding: 12px;">
                @foreach($schedules as $index => $item)
                @php
                    $listSubj = $item->subjectAssignment?->subject?->name ?? 'Subject';
                    $teacherUser = $item->subjectAssignment?->teacher;
                    $listTeacher = $teacherUser?->name ?? 'TBA';
                    $teacherAvatar = $teacherUser?->avatar_url;
                    $listRoom = $item->room ?? 'Room 201';
                    $listTime = $item->formatted_time;
                    $listSY = $item->subjectAssignment?->schoolYear?->name ?? $selectedYearName;
                @endphp
                <div class="portal-card-record" style="cursor: pointer; margin-bottom: 12px; border-left: 3px solid #07095a;" onclick="openSubjectModal(@js([
                        'subject' => $listSubj,
                        'teacher' => $listTeacher,
                        'day' => $item->day_of_week,
                        'time' => $listTime,
                        'room' => $listRoom,
                        'grade' => $studentGrade,
                        'section' => $studentSection,
                        'school_year' => $listSY,
                    ]))">
                    <div class="portal-card-header" style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                        <div>
                            <div class="portal-card-title">{{ $listSubj }}</div>
                            <div class="portal-card-subtitle">{{ $listSY }}</div>
                        </div>
                        <span class="list-day-badge">
                            <i data-lucide="calendar" style="width:12px;height:12px;color:#cf0707;"></i>
                            {{ $item->day_of_week }}
                        </span>
                    </div>
                    <div class="portal-card-body">
                        <div class="portal-card-field">
                            <span class="portal-card-label">Teacher:</span>
                            <span class="portal-card-value font-semibold" style="display: flex; align-items: center; gap: 6px;">
                                <div class="teacher-avatar-circle" style="width: 22px; height: 22px; font-size: 0.65rem;">
                                    @if($teacherAvatar)
                                        <img src="{{ $teacherAvatar }}" alt="{{ $listTeacher }}">
                                    @else
                                        {{ strtoupper(substr($listTeacher, 0, 1)) }}
                                    @endif
                                </div>
                                {{ $listTeacher }}
                            </span>
                        </div>
                        <div class="portal-card-field">
                            <span class="portal-card-label">Time:</span>
                            <span class="portal-card-value font-bold" style="color: #07095a;">{{ $listTime }}</span>
                        </div>
                        <div class="portal-card-field">
                            <span class="portal-card-label">Room:</span>
                            <span class="portal-card-value" style="display: flex; align-items: center; gap: 4px; color: #475569;">
                                <i data-lucide="map-pin" style="width:12px;height:12px;color:#b45309;"></i>
                                {{ $listRoom }}
                            </span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

@else
    {{-- =========================================================================
         3. EMPTY STATE CARD
         ========================================================================= --}}
    <div class="empty-schedule-card">
        <div class="empty-schedule-icon">
            <i data-lucide="calendar-x" style="width: 32px; height: 32px; color: #cf0707;"></i>
        </div>
        <h4 class="empty-schedule-title">No Class Schedule Available</h4>
        <p class="empty-schedule-desc">
            Your class schedule has not been assigned yet. Please contact the school administration for assistance.
        </p>
    </div>
@endif

{{-- =============================================================================
     4. READ-ONLY SUBJECT DETAILS MODAL
     ============================================================================= --}}
<div id="subject-detail-modal" class="cca-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="cca-modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-subject-name">
        <div class="cca-modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i data-lucide="book-open" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                <h4 id="modal-subject-name" class="cca-modal-title">Subject Details</h4>
            </div>
            <button type="button" class="cca-modal-close-btn" onclick="closeSubjectModal()" aria-label="Close dialog">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>

        <div class="cca-modal-body">
            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="book" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Subject:</span>
                </div>
                <div id="modal-subject" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="user" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Teacher:</span>
                </div>
                <div id="modal-teacher" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="calendar" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Day:</span>
                </div>
                <div id="modal-day" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="clock" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Time:</span>
                </div>
                <div id="modal-time" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="map-pin" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Room:</span>
                </div>
                <div id="modal-room" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="school" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Grade:</span>
                </div>
                <div id="modal-grade" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="layers" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Section:</span>
                </div>
                <div id="modal-section" class="modal-detail-value">-</div>
            </div>

            <div class="modal-detail-row">
                <div class="modal-detail-label">
                    <i data-lucide="calendar-days" style="width:14px;height:14px;color:#cf0707;"></i>
                    <span>Academic Year:</span>
                </div>
                <div id="modal-sy" class="modal-detail-value">-</div>
            </div>

            <div class="modal-readonly-notice">
                <i data-lucide="shield-alert" style="width:16px;height:16px;color:#07095a;flex-shrink:0;"></i>
                <span>This class schedule is official and read-only for students. Please contact school administration for questions or inquiries.</span>
            </div>
        </div>

        <div class="cca-modal-footer">
            <button type="button" class="btn-modal-close" onclick="closeSubjectModal()">
                Close
            </button>
        </div>
    </div>
</div>

{{-- =============================================================================
     5. CLIENT-SIDE INTERACTIVITY SCRIPT
     ============================================================================= --}}
<script>
    // State management
    let currentWeekOffset = 0; // 0 = current week, -1 = last week, +1 = next week
    let currentView = 'weekly';
    const daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    document.addEventListener('DOMContentLoaded', () => {
        // Restore view from URL if present
        const urlParams = new URLSearchParams(window.location.search);
        const viewParam = urlParams.get('view');
        if (viewParam === 'list') {
            switchScheduleView('list');
        } else {
            switchScheduleView('weekly');
        }

        updateWeekDisplay();
        highlightTodayColumn();
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });

    /**
     * Switch view between 'weekly' grid and 'list' table
     */
    function switchScheduleView(view) {
        currentView = view;
        const weeklySection = document.getElementById('weekly-view-section');
        const listSection = document.getElementById('list-view-section');
        const btnWeekly = document.getElementById('toggle-view-weekly');
        const btnList = document.getElementById('toggle-view-list');

        if (view === 'weekly') {
            if (weeklySection) weeklySection.style.display = 'block';
            if (listSection) listSection.style.display = 'none';
            btnWeekly?.classList.add('active');
            btnList?.classList.remove('active');
        } else {
            if (weeklySection) weeklySection.style.display = 'none';
            if (listSection) listSection.style.display = 'block';
            btnWeekly?.classList.remove('active');
            btnList?.classList.add('active');
        }

        // Update URL query state without full page reload
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('view', view);
            window.history.replaceState({}, '', url.toString());
        }
    }

    /**
     * Handle Academic Year Dropdown change with preservation of view state
     */
    function handleAcademicYearChange(selectedSyId) {
        const loader = document.getElementById('global-loader');
        if (loader) loader.classList.add('active');

        const url = new URL(window.location.href);
        url.searchParams.set('school_year_id', selectedSyId);
        url.searchParams.set('view', currentView);
        window.location.href = url.toString();
    }

    function reloadCurrentSchedule() {
        window.location.reload();
    }

    /**
     * Navigate week offset by delta (-1 or +1)
     */
    function navigateWeek(delta) {
        currentWeekOffset += delta;
        updateWeekDisplay();
    }

    /**
     * Reset to current week & highlight Today
     */
    function goToTodayWeek() {
        currentWeekOffset = 0;
        updateWeekDisplay();
        highlightTodayColumn(true);
    }

    /**
     * Calculate and format the Monday-Friday date range for currentWeekOffset
     */
    function updateWeekDisplay() {
        const now = new Date();
        const currentDayIndex = now.getDay(); // 0 is Sun, 1 is Mon, 6 is Sat
        
        // Calculate Monday of the current week
        const mondayOffset = currentDayIndex === 0 ? -6 : 1 - currentDayIndex;
        const monday = new Date(now);
        monday.setDate(now.getDate() + mondayOffset + (currentWeekOffset * 7));

        const friday = new Date(monday);
        friday.setDate(monday.getDate() + 4);

        // Header Range: e.g. "September 28 – October 2, 2026"
        const monMonth = monday.toLocaleDateString('en-US', { month: 'long' });
        const friMonth = friday.toLocaleDateString('en-US', { month: 'long' });
        const monDay = monday.getDate();
        const friDay = friday.getDate();
        const year = friday.getFullYear();

        let rangeText = '';
        if (monMonth === friMonth) {
            rangeText = `${monMonth} ${monDay} – ${friDay}, ${year}`;
        } else {
            rangeText = `${monMonth} ${monDay} – ${friMonth} ${friDay}, ${year}`;
        }

        const rangeEl = document.getElementById('week-date-range');
        if (rangeEl) {
            rangeEl.textContent = rangeText;
        }

        // Update column sub-dates (Mon-Fri)
        daysOfWeek.forEach((dayName, idx) => {
            const dayDate = new Date(monday);
            dayDate.setDate(monday.getDate() + idx);
            const dateStr = dayDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            
            const desktopThDate = document.getElementById(`date-th-${dayName}`);
            if (desktopThDate) {
                desktopThDate.textContent = dateStr;
            }

            const mobileDateEl = document.getElementById(`mobile-date-${dayName}`);
            if (mobileDateEl) {
                mobileDateEl.textContent = dateStr;
            }
        });
    }

    /**
     * Highlight Today's column if viewing the current week
     */
    function highlightTodayColumn(shouldScroll = false) {
        // Clear previous highlights
        document.querySelectorAll('.col-today').forEach(el => el.classList.remove('col-today'));
        document.querySelectorAll('.today-active').forEach(el => el.classList.remove('today-active'));

        if (currentWeekOffset !== 0) return; // Only highlight on actual current week

        const now = new Date();
        const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const todayName = dayNames[now.getDay()];

        if (daysOfWeek.includes(todayName)) {
            // Desktop Header
            const th = document.getElementById(`th-${todayName}`);
            if (th) {
                th.classList.add('col-today');
            }

            // Desktop Cells
            document.querySelectorAll(`.day-slot-cell[data-day="${todayName}"]`).forEach(td => {
                td.classList.add('col-today');
            });

            // Mobile Card
            const mobileCard = document.getElementById(`mobile-day-${todayName}`);
            if (mobileCard) {
                mobileCard.classList.add('today-active');
                if (shouldScroll) {
                    mobileCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }

            // Scroll desktop table horizontally to today if on mobile/tablet view
            if (shouldScroll && th) {
                th.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        }
    }

    /**
     * Open Read-only Subject Details Modal
     */
    function openSubjectModal(details) {
        const modal = document.getElementById('subject-detail-modal');
        if (!modal) return;

        document.getElementById('modal-subject-name').textContent = details.subject || 'Subject Details';
        document.getElementById('modal-subject').textContent = details.subject || 'N/A';
        document.getElementById('modal-teacher').textContent = details.teacher || 'TBA';
        document.getElementById('modal-day').textContent = details.day || 'N/A';
        document.getElementById('modal-time').textContent = details.time || 'N/A';
        document.getElementById('modal-room').textContent = details.room || 'TBA';
        document.getElementById('modal-grade').textContent = details.grade || 'Grade 4';
        document.getElementById('modal-section').textContent = details.section || 'Regular';
        document.getElementById('modal-sy').textContent = details.school_year || '2024–2025';

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    /**
     * Close Subject Details Modal
     */
    function closeSubjectModal() {
        const modal = document.getElementById('subject-detail-modal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    /**
     * Close on backdrop click
     */
    function handleBackdropClick(event) {
        if (event.target.id === 'subject-detail-modal') {
            closeSubjectModal();
        }
    }

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSubjectModal();
        }
    });
</script>
@endsection
