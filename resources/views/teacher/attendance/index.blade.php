@extends('layouts.dashboard')

@section('title', 'Daily Attendance Roll-Call - Faculty Portal')
@section('page_title', 'Daily Attendance Monitoring')

@section('content')
<style>
/* ==========================================================================
   CCA FACULTY ATTENDANCE MONITORING — CARD STRUCTURE & RESPONSIVE LAYOUT
   Matches CCA brand aesthetics while adhering to responsive card structure
   ========================================================================== */
:root {
    --navy: #07095a;
    --navy-2: #143a91;
    --navy-text: #07095a;
    --yellow: #ffde1b;
    --red: #cf0707;
    --present: #059669;
    --late: #d97706;
    --absent: #cf0707;
    --excused: #7c3aed;
    --bg: #f8fafc;
    --card: #ffffff;
    --line: #e2e8f0;
    --muted: #64748b;
    --soft: #f8fafc;
}

.teacher-att-container {
    display: flex;
    flex-direction: column;
    gap: 22px;
    padding-bottom: 24px;
}

/* ─── Heading ─── */
.att-heading-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}
.att-heading h1 {
    margin: 0 0 6px;
    font-size: 26px;
    font-weight: 800;
    line-height: 1.2;
    color: var(--navy);
    letter-spacing: -0.01em;
    font-family: 'Outfit', sans-serif;
}
.att-heading p {
    margin: 0;
    font-size: 15px;
    color: var(--muted);
    line-height: 1.45;
}
.pill-btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 20px;
    border-radius: 21px;
    border: 1.5px solid var(--line);
    background: #ffffff;
    color: var(--navy);
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-decoration: none;
    transition: all 0.2s ease;
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.03);
}
.pill-btn-back:hover {
    border-color: var(--navy);
    background: #f1f5f9;
    color: var(--navy);
    transform: translateY(-1px);
}

/* ─── Filter Controls Card ─── */
.att-filter-card {
    background: #ffffff;
    border: 1.5px solid var(--line);
    border-radius: 20px;
    padding: 20px 24px;
    box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
}
.att-filter-grid {
    display: flex;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 16px;
}
.filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.filter-group label {
    font-size: 0.76rem;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin: 0;
}
.filter-input {
    height: 44px;
    padding: 0 14px;
    border-radius: 10px;
    border: 1.5px solid var(--line);
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--navy);
    background: #ffffff;
    transition: border-color 0.15s ease;
}
.filter-input:focus {
    border-color: var(--navy);
    outline: none;
    box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
}
.sched-info-badge {
    margin-left: auto;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 12px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 0.82rem;
    font-weight: 700;
}

/* ─── Schedule Notice Card ─── */
.schedule-notice-card {
    border-radius: 18px;
    padding: 18px 22px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    border: 1.5px solid transparent;
}
.schedule-notice-card.holiday {
    background: #fefce8;
    border-color: #fef08a;
    color: #854d0e;
}
.schedule-notice-card.no_scheduled_class {
    background: #f5f3ff;
    border-color: #ddd6fe;
    color: #5b21b6;
}
.schedule-notice-card.weekend {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #334155;
}
.notice-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    background: #ffffff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
}
.notice-content h4 {
    margin: 0 0 4px;
    font-size: 0.96rem;
    font-weight: 800;
}
.notice-content p {
    margin: 0;
    font-size: 0.85rem;
    line-height: 1.45;
    opacity: 0.9;
}

/* ─── Stats Grid (5 / 6 / 2 columns matching specification) ─── */
.stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
}
.stat {
    background: #ffffff;
    border: 1px solid var(--line);
    border-left: 5px solid var(--c);
    border-radius: 18px;
    padding: 18px 20px;
    box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(7, 9, 90, 0.06);
}
.stat small {
    display: block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #36415f;
    text-transform: uppercase;
}
.stat .num {
    margin: 10px 0 6px;
    font-size: 34px;
    font-weight: 800;
    line-height: 1;
    color: var(--c);
    font-family: 'Outfit', sans-serif;
}
.stat p {
    margin: 0;
    font-size: 13px;
    color: var(--c);
    opacity: 0.9;
    font-weight: 600;
}
.stat.total { --c: var(--navy); }
.stat.present { --c: var(--present); }
.stat.late { --c: var(--late); }
.stat.absent { --c: var(--absent); }
.stat.excused { --c: var(--excused); }

/* ─── Roll-Call Roster Card ─── */
.att-roster-card {
    background: #ffffff;
    border: 1.5px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
    overflow: hidden;
}
.att-roster-header {
    padding: 18px 24px;
    background: #ffffff;
    border-bottom: 1.5px solid var(--line);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}
.roster-title-box {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.roster-title-box h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--navy);
    font-family: 'Outfit', sans-serif;
}
.pupil-count-badge {
    font-size: 0.78rem;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 8px;
    color: #475569;
    font-weight: 700;
}
.btn-action-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.btn-mark-all {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    font-size: 0.82rem;
    font-weight: 800;
    color: #059669;
    border: 1.5px solid #a7f3d0;
    background: #ecfdf5;
    cursor: pointer;
    transition: all 0.18s ease;
}
.btn-mark-all:hover {
    background: #d1fae5;
    border-color: #059669;
    transform: translateY(-1px);
}
.btn-save-roster {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 22px;
    border-radius: 10px;
    font-size: 0.88rem;
    font-weight: 800;
    color: #ffffff;
    background: var(--navy);
    border: none;
    cursor: pointer;
    transition: all 0.18s ease;
    box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
}
.btn-save-roster:hover {
    background: var(--navy-2);
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(7, 9, 90, 0.25);
}

/* ─── Responsive Roster Structure (Desktop Table / Mobile Cards) ─── */
.att-table {
    width: 100%;
    border-collapse: collapse;
}
.att-table th {
    background: #f8fafc;
    color: var(--navy);
    font-weight: 800;
    text-transform: uppercase;
    font-size: 0.74rem;
    letter-spacing: 0.06em;
    padding: 14px 20px;
    border-bottom: 2px solid var(--line);
    text-align: left;
}
.att-table td {
    padding: 14px 20px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.att-table tr:hover td {
    background: #fbfcfe;
}

/* Status Pill Radio Group */
.status-pill-group {
    display: inline-flex;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 12px;
    gap: 4px;
}
.status-pill-label {
    margin: 0;
    cursor: pointer;
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.18s ease;
    color: #64748b;
    user-select: none;
}
.status-pill-label input[type="radio"] {
    display: none;
}
.status-pill-label.active-present {
    background: var(--present);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.3);
}
.status-pill-label.active-late {
    background: var(--late);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(217, 119, 6, 0.3);
}
.status-pill-label.active-absent {
    background: var(--absent);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(207, 7, 7, 0.3);
}
.status-pill-label.active-excused {
    background: var(--excused);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(124, 58, 237, 0.3);
}

.pupil-avatar-initials {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(7, 9, 90, 0.08);
    color: var(--navy);
    font-weight: 800;
    font-size: 0.8rem;
    display: inline-grid;
    place-items: center;
    flex-shrink: 0;
    overflow: hidden;
}
.pupil-avatar-initials img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}
.pupil-meta-block {
    display: flex;
    align-items: center;
    gap: 12px;
}
.pupil-name-txt {
    font-weight: 800;
    color: var(--navy);
    font-size: 0.92rem;
    margin-bottom: 2px;
}
.pupil-id-tag {
    font-family: monospace;
    font-size: 0.78rem;
    color: #64748b;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 5px;
    font-weight: 600;
}
.att-remarks-input {
    width: 100%;
    padding: 8px 12px;
    font-size: 0.84rem;
    border: 1.5px solid #cbd5e1;
    border-radius: 8px;
    color: #1e293b;
    background: #ffffff;
    transition: all 0.15s ease;
}
.att-remarks-input:focus {
    border-color: var(--navy);
    outline: none;
    box-shadow: 0 0 0 2px rgba(7, 9, 90, 0.1);
}

/* Pupil Meta Block (Desktop) */
.pupil-meta-block {
    display: flex;
    align-items: center;
    gap: 12px;
}

/* Mobile Pupil Card Headers (Hidden on Desktop) */
.mobile-card-header {
    display: none;
}

/* Bottom Roster Footer Bar */
.att-roster-footer {
    padding: 16px 24px;
    background: #f8fafc;
    border-top: 1.5px solid var(--line);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

/* Mobile Sticky Bottom Save Bar */
.att-mobile-sticky-save {
    display: none;
}

/* ==========================================================================
   RESPONSIVE BREAKPOINTS (Tablets & Mobile)
   ========================================================================== */

/* Tablet (max-width: 1100px) */
@media (max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }
    .stats .stat.total { grid-column: span 3; }
    .stats .stat.present { grid-column: span 3; }
    .stats .stat.late,
    .stats .stat.absent,
    .stats .stat.excused { grid-column: span 2; }
}

/* Mobile (max-width: 768px): Card Structure Transformation */
@media (max-width: 768px) {
    .teacher-att-container {
        gap: 16px;
        padding-bottom: 76px; /* Spacing for sticky bottom save bar */
    }
    .att-heading h1 {
        font-size: 22px;
    }
    .att-heading p {
        font-size: 13px;
    }
    .pill-btn-back {
        height: 38px;
        padding: 0 16px;
        font-size: 12px;
    }

    /* Filter card mobile */
    .att-filter-card {
        padding: 16px;
        border-radius: 16px;
    }
    .att-filter-grid {
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
    }
    .filter-group {
        width: 100%;
    }
    .filter-input {
        width: 100%;
    }
    .sched-info-badge {
        margin-left: 0;
        width: 100%;
        justify-content: center;
    }

    /* Stats mobile: 2-column layout matching specification */
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .stats .stat,
    .stats .stat.total,
    .stats .stat.present,
    .stats .stat.late,
    .stats .stat.absent,
    .stats .stat.excused {
        grid-column: auto;
    }
    .stats .stat.total {
        grid-column: 1 / -1;
    }
    .stat {
        padding: 16px 16px 14px;
        border-radius: 16px;
    }
    .stat small { font-size: 11px; }
    .stat .num { font-size: 28px; margin: 8px 0 6px; }
    .stat p { font-size: 12px; }

    /* Transform Table into Standalone Cards */
    .att-roster-card {
        border-radius: 16px;
    }
    .att-roster-header {
        padding: 16px;
    }
    .btn-action-group {
        width: 100%;
        justify-content: space-between;
    }
    .btn-mark-all,
    .btn-save-roster {
        flex: 1;
        justify-content: center;
        font-size: 0.8rem;
        padding: 8px 12px;
    }

    .att-table {
        display: block;
        padding: 12px;
    }
    .att-table thead {
        display: none; /* Hide table headers on mobile */
    }
    .att-table tbody {
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
    }
    .att-table tr {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1.5px solid var(--line);
        border-radius: 14px;
        padding: 14px;
        gap: 12px;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.03);
    }
    .att-table td {
        display: block;
        padding: 0;
        border-bottom: none;
    }
    .att-table td.col-index,
    .att-table td.col-lrn {
        display: none !important; /* Hide redundant index & LRN columns on mobile */
    }

    .pupil-meta-block {
        display: none !important; /* Hide desktop meta block on mobile */
    }

    /* Mobile Pupil Header */
    .mobile-card-header {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .mobile-pupil-num {
        font-size: 0.72rem;
        font-weight: 800;
        color: #94a3b8;
        background: #f8fafc;
        padding: 2px 8px;
        border-radius: 6px;
    }

    /* Mobile Status Pill Radio Group: 2x2 Grid with Touch Targets */
    .status-pill-group {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 6px;
        width: 100%;
        padding: 4px;
        background: #f8fafc;
        border: 1px solid var(--line);
    }
    .status-pill-label {
        height: 44px; /* Minimum 44px mobile touch target */
        justify-content: center;
        font-size: 0.82rem;
        border-radius: 8px;
    }

    .att-remarks-input {
        font-size: 0.85rem;
        padding: 10px 12px;
    }

    .att-roster-footer {
        display: none; /* Replaced by sticky save bar on mobile */
    }

    /* Sticky Bottom Save Bar on Mobile */
    .att-mobile-sticky-save {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        height: 64px;
        background: #ffffff;
        border-top: 1.5px solid var(--line);
        padding: 0 16px;
        z-index: 40;
        box-shadow: 0 -4px 16px rgba(7, 9, 90, 0.08);
    }
    .sticky-tally {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--navy);
        line-height: 1.2;
    }
    .sticky-tally span {
        font-size: 0.72rem;
        color: var(--muted);
        display: block;
    }
    .sticky-btn-save {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 42px;
        padding: 0 18px;
        border-radius: 10px;
        background: var(--navy);
        color: #ffffff;
        font-weight: 800;
        font-size: 0.84rem;
        border: none;
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.25);
    }
}

/* ==========================================================================
   PRINT SPECIFIC STYLES
   ========================================================================== */
@media print {
    .portal-bnav, .portal-scrim, .portal-sheet, .portal-bottom-nav, .cca-public-bnav,
    .bottom-nav, .sidebar, .sidebar-overlay, .topbar, .app-header, header, footer,
    .att-heading-bar, .att-filter-card, .btn-action-group, .att-roster-footer,
    .att-mobile-sticky-save, .pill-btn-back, .no-print, .btn-mark-all, .btn-save-roster,
    .schedule-notice-card {
        display: none !important;
        visibility: hidden !important;
    }
    body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
    }
    .teacher-att-container {
        padding: 0 !important;
        gap: 12px !important;
    }
    .att-roster-card {
        border: 1px solid #000000 !important;
        box-shadow: none !important;
        border-radius: 0 !important;
    }
    .att-table {
        display: table !important;
        width: 100% !important;
    }
    .att-table thead {
        display: table-header-group !important;
    }
    .att-table tbody {
        display: table-row-group !important;
    }
    .att-table tr {
        display: table-row !important;
        border: none !important;
        padding: 0 !important;
        box-shadow: none !important;
    }
    .att-table td {
        display: table-cell !important;
        border: 1px solid #94a3b8 !important;
        padding: 8px 12px !important;
    }
    .att-table th {
        background: #f1f5f9 !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
    }
    .col-index,
    .col-lrn {
        display: table-cell !important;
    }
    .mobile-card-header {
        display: none !important;
    }
    .pupil-meta-block {
        display: flex !important;
    }
    .print-attendance-header {
        display: block !important;
        margin-bottom: 16px;
    }
}

.print-attendance-header {
    display: none;
}
</style>

<div class="teacher-att-container">
    {{-- Print Header (Shown only when printing) --}}
    <div class="print-attendance-header">
        <div style="display:flex; align-items:center; gap:16px; border-bottom:2px solid #07095a; padding-bottom:12px;">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Crest" style="width:65px; height:65px; object-fit:contain; flex-shrink:0;">
            <div style="flex:1;">
                <h1 style="margin:0; color:#07095a; font-family:'Outfit','Montserrat',sans-serif; font-size:1.35rem; font-weight:900; letter-spacing:0.02em; text-transform:uppercase;">Christ Centered Academy of Lipa City Inc.</h1>
                <div style="font-size:0.8rem; color:#475569; font-weight:600; margin-top:2px;">Purok 1, Inosluban, Lipa City, Batangas &bull; School ID: 427030 &bull; Tel: (043) 404-9927</div>
                <div style="font-size:0.85rem; color:#cf0707; font-weight:800; text-transform:uppercase; letter-spacing:0.04em; margin-top:4px;">Daily Student Attendance Roll-Call Sheet</div>
            </div>
            <div style="text-align:right; font-size:0.75rem; color:#475569; line-height:1.45; flex-shrink:0;">
                <div><strong>Grade:</strong> {{ $selectedGrade }}</div>
                <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($selectedDate)->format('F d, Y (l)') }}</div>
                <div><strong>Total Enrolled:</strong> {{ $counts['total'] }} pupils</div>
                <div><strong>Printed:</strong> {{ now()->format('M d, Y h:i A') }}</div>
            </div>
        </div>
    </div>

    {{-- ─── Heading Bar ─── --}}
    <div class="att-heading-bar">
        <div class="att-heading">
            <h1>Daily Student Attendance Monitoring</h1>
            <p>Record and review student presence, punctuality, and absences for parent transparency.</p>
        </div>
        <div>
            <a href="{{ route('teacher.dashboard') }}" class="pill-btn-back">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>BACK TO DASHBOARD</span>
            </a>
        </div>
    </div>

    {{-- ─── Alerts & Flash Messages ─── --}}
    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 14px 18px; border-radius: 12px; font-weight: 700; font-size: 0.9rem; display: flex; align-items: center; gap: 10px; box-shadow: 0 2px 6px rgba(5,150,105,0.06);">
            <i data-lucide="check-circle" style="width: 20px; height: 20px; color: #059669; flex-shrink: 0;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 14px 18px; border-radius: 12px; font-weight: 700; font-size: 0.9rem;">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                <i data-lucide="alert-triangle" style="width: 18px; height: 18px; color: #cf0707;"></i>
                <span>Please correct the errors below:</span>
            </div>
            <ul style="margin: 0; padding-left: 20px; font-weight: 600; font-size: 0.84rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ─── Filter Controls Card ─── --}}
    <div class="att-filter-card">
        <form method="GET" action="{{ route('teacher.attendance.index') }}" id="filterAttendanceForm">
            <div class="att-filter-grid">
                <div class="filter-group">
                    <label for="att_date">Attendance Date</label>
                    <input type="date" id="att_date" name="date" value="{{ $selectedDate }}" class="filter-input" onchange="document.getElementById('filterAttendanceForm').submit();">
                </div>

                <div class="filter-group">
                    <label for="att_grade">Grade Level / Section</label>
                    <select id="att_grade" name="grade_level" class="filter-input" style="min-width: 180px;" onchange="document.getElementById('filterAttendanceForm').submit();">
                        @foreach($assignedGrades as $g)
                            <option value="{{ $g }}" {{ $selectedGrade === $g ? 'selected' : '' }}>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn-save-roster" style="height: 44px; padding: 0 18px;">
                        <i data-lucide="refresh-cw" style="width: 15px; height: 15px;"></i>
                        <span>Load Roster</span>
                    </button>
                </div>

                {{-- Schedule Timetable Indicator --}}
                <div class="sched-info-badge" title="Days when this grade level has scheduled classes according to the timetable">
                    <i data-lucide="calendar" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                    <span>Classes Scheduled: <strong>{{ implode(', ', $scheduledDays) }}</strong></span>
                </div>
            </div>
        </form>
    </div>

    {{-- ─── Class Schedule & School Calendar Notice Banner ─── --}}
    @if(isset($classDayInfo) && !$classDayInfo['has_class'])
        @php
            $noticeClass = $classDayInfo['reason'] ?? 'no_scheduled_class';
            $noticeIcon = match($classDayInfo['reason']) {
                'holiday' => 'party-popper',
                'weekend' => 'coffee',
                default   => 'calendar-off',
            };
        @endphp
        <div class="schedule-notice-card {{ $noticeClass }}">
            <div class="notice-icon">
                <i data-lucide="{{ $noticeIcon }}" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="notice-content">
                @if($classDayInfo['reason'] === 'holiday')
                    <h4>School Calendar Event: {{ $classDayInfo['event_title'] }}</h4>
                    <p>Classes are officially suspended today. Attendance roll-call is not required according to the academic calendar.</p>
                @elseif($classDayInfo['reason'] === 'weekend')
                    <h4>Weekend (School Closed)</h4>
                    <p>No regular academic classes are scheduled on {{ $classDayInfo['day_name'] }}s.</p>
                @else
                    <h4>No Classes Scheduled on {{ $classDayInfo['day_name'] }}s for {{ $selectedGrade }}</h4>
                    <p>According to the active timetable, {{ $selectedGrade }} has no classes on {{ $classDayInfo['day_name'] }}s (Classes are held on: <strong>{{ implode(', ', $scheduledDays) }}</strong>). Daily roll-call is excluded for this date.</p>
                @endif
            </div>
        </div>
    @endif

    {{-- ─── Metrics Grid (5 / 6 / 2 columns matching specification) ─── --}}
    <section class="stats" aria-label="Attendance summary">
        <article class="stat total">
            <small>TOTAL ENROLLED</small>
            <div class="num" id="counter_total">{{ $counts['total'] }}</div>
            <p>{{ $selectedGrade }} Pupil Roster</p>
        </article>

        <article class="stat present">
            <small>PRESENT</small>
            <div class="num" id="counter_present">{{ $counts['present'] }}</div>
            <p>Attended on time</p>
        </article>

        <article class="stat late">
            <small>LATE / TARDY</small>
            <div class="num" id="counter_late">{{ $counts['late'] }}</div>
            <p>Arrived past roll-call</p>
        </article>

        <article class="stat absent">
            <small>ABSENT</small>
            <div class="num" id="counter_absent">{{ $counts['absent'] }}</div>
            <p>Unattended session</p>
        </article>

        <article class="stat excused">
            <small>EXCUSED</small>
            <div class="num" id="counter_excused">{{ $counts['excused'] }}</div>
            <p>Excused with notice</p>
        </article>
    </section>

    {{-- ─── Enrollment Roster & Roll-Call Form ─── --}}
    <div class="att-roster-card">
        <form action="{{ route('teacher.attendance.store') }}" method="POST" id="attendanceRosterForm">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
            <input type="hidden" name="grade_level" value="{{ $selectedGrade }}">

            <div class="att-roster-header">
                <div class="roster-title-box">
                    <h3>{{ $selectedGrade }} Roll-Call Roster</h3>
                    <span class="pupil-count-badge">{{ $students->count() }} Pupils</span>
                    <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">
                        Date: <strong style="color: var(--navy);">{{ \Carbon\Carbon::parse($selectedDate)->format('l, F d, Y') }}</strong>
                    </span>
                </div>

                <div class="btn-action-group">
                    <button type="button" id="btn_mark_all_present" class="btn-mark-all" title="Mark all enrolled pupils as Present">
                        <i data-lucide="check-check" style="width: 15px; height: 15px;"></i>
                        <span>Mark All Present</span>
                    </button>
                    <button type="submit" class="btn-save-roster">
                        <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                        <span>Save Attendance</span>
                    </button>
                </div>
            </div>

            @if($students->isEmpty())
                <div style="text-align: center; padding: 60px 20px; color: var(--muted);">
                    <i data-lucide="users" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 12px;"></i>
                    <h4 style="color: var(--navy); font-weight: 800; margin: 0 0 6px;">No Students Enrolled</h4>
                    <p style="margin: 0; font-size: 0.88rem;">There are currently no students enrolled in {{ $selectedGrade }}.</p>
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table class="att-table">
                        <thead>
                            <tr>
                                <th style="width: 48px; text-align: center;">#</th>
                                <th style="min-width: 220px;">Name of Pupil</th>
                                <th style="min-width: 130px;">LRN / Student ID</th>
                                <th style="min-width: 320px;">Daily Attendance Status</th>
                                <th style="min-width: 200px;">Remarks (Optional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $pupil)
                                @php
                                    $rec = $existingAttendances->get($pupil->id);
                                    $currentStatus = $rec ? $rec->status : 'present';
                                    $currentRemarks = $rec ? $rec->remarks : '';

                                    $middle = !empty($pupil->middle_name) ? ' ' . strtoupper(substr(trim($pupil->middle_name), 0, 1)) . '.' : '';
                                    $fullName = trim($pupil->last_name . ', ' . $pupil->first_name . $middle);
                                    if(empty(trim($pupil->last_name . $pupil->first_name))) {
                                        $fullName = $pupil->user?->name ?? 'Student #' . $pupil->id;
                                    }
                                @endphp
                                <tr>
                                    {{-- Desktop Index Column --}}
                                    <td class="col-index" style="text-align: center; font-weight: 800; color: #94a3b8; font-size: 0.82rem;">
                                        {{ $index + 1 }}
                                    </td>

                                    {{-- Pupil Info --}}
                                    <td>
                                        {{-- Mobile Card Header --}}
                                        <div class="mobile-card-header">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="pupil-avatar-initials">
                                                    @if($pupil->avatar_url)
                                                        <img src="{{ $pupil->avatar_url }}" alt="{{ $fullName }}">
                                                    @else
                                                        {{ $pupil->initials }}
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="pupil-name-txt">{{ $fullName }}</div>
                                                    <span class="pupil-id-tag">LRN: {{ $pupil->lrn ?? $pupil->student_number ?? '—' }}</span>
                                                </div>
                                            </div>
                                            <span class="mobile-pupil-num">#{{ $index + 1 }}</span>
                                        </div>

                                        {{-- Desktop Meta Block --}}
                                        <div class="pupil-meta-block">
                                            <div class="pupil-avatar-initials">
                                                @if($pupil->avatar_url)
                                                    <img src="{{ $pupil->avatar_url }}" alt="{{ $fullName }}">
                                                @else
                                                    {{ $pupil->initials }}
                                                @endif
                                            </div>
                                            <div>
                                                <div class="pupil-name-txt">{{ $fullName }}</div>
                                                <div style="font-size: 0.75rem; color: #64748b;">
                                                    {{ $pupil->gender ? ucfirst($pupil->gender) : 'Pupil' }} &bull; {{ $pupil->section ?? 'Regular' }}
                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="attendances[{{ $index }}][student_id]" value="{{ $pupil->id }}">
                                    </td>

                                    {{-- LRN / Student Number --}}
                                    <td class="col-lrn">
                                        <span class="pupil-id-tag">
                                            {{ $pupil->lrn ?? $pupil->student_number ?? '—' }}
                                        </span>
                                    </td>

                                    {{-- Status Radio Pills --}}
                                    <td>
                                        <div class="status-pill-group">
                                            <label class="status-pill-label {{ $currentStatus === 'present' ? 'active-present' : '' }}">
                                                <input type="radio" name="attendances[{{ $index }}][status]" value="present" {{ $currentStatus === 'present' ? 'checked' : '' }} onchange="updatePillStyle(this)">
                                                <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                                                <span>Present</span>
                                            </label>

                                            <label class="status-pill-label {{ $currentStatus === 'late' ? 'active-late' : '' }}">
                                                <input type="radio" name="attendances[{{ $index }}][status]" value="late" {{ $currentStatus === 'late' ? 'checked' : '' }} onchange="updatePillStyle(this)">
                                                <i data-lucide="clock" style="width: 14px; height: 14px;"></i>
                                                <span>Late</span>
                                            </label>

                                            <label class="status-pill-label {{ $currentStatus === 'absent' ? 'active-absent' : '' }}">
                                                <input type="radio" name="attendances[{{ $index }}][status]" value="absent" {{ $currentStatus === 'absent' ? 'checked' : '' }} onchange="updatePillStyle(this)">
                                                <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                                                <span>Absent</span>
                                            </label>

                                            <label class="status-pill-label {{ $currentStatus === 'excused' ? 'active-excused' : '' }}">
                                                <input type="radio" name="attendances[{{ $index }}][status]" value="excused" {{ $currentStatus === 'excused' ? 'checked' : '' }} onchange="updatePillStyle(this)">
                                                <i data-lucide="shield-check" style="width: 14px; height: 14px;"></i>
                                                <span>Excused</span>
                                            </label>
                                        </div>
                                    </td>

                                    {{-- Remarks Input --}}
                                    <td>
                                        <input type="text" name="attendances[{{ $index }}][remarks]" value="{{ $currentRemarks }}" placeholder="Optional notes (e.g. Arrived 8:15 AM)..." class="att-remarks-input">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Desktop Roster Footer --}}
                <div class="att-roster-footer">
                    <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">
                        Verify all pupil attendance states before finalizing submission.
                    </span>
                    <button type="submit" class="btn-save-roster">
                        <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                        <span>Save Attendance Records</span>
                    </button>
                </div>
            @endif
        </form>
    </div>

    {{-- Mobile Sticky Bottom Save Bar --}}
    @if(!$students->isEmpty())
        <div class="att-mobile-sticky-save">
            <div class="sticky-tally">
                <span id="sticky_summary_sub">Ready to Submit</span>
                <span id="sticky_summary_main" style="color: var(--navy); font-size: 0.88rem; font-weight: 800;">
                    {{ $counts['present'] }} Present &bull; {{ $counts['late'] }} Late
                </span>
            </div>
            <button type="button" class="sticky-btn-save" onclick="document.getElementById('attendanceRosterForm').submit();">
                <i data-lucide="save" style="width: 15px; height: 15px;"></i>
                <span>Save</span>
            </button>
        </div>
    @endif
</div>

<script>
    function updatePillStyle(radio) {
        const group = radio.closest('.status-pill-group');
        const labels = group.querySelectorAll('.status-pill-label');
        
        labels.forEach(lbl => {
            lbl.classList.remove('active-present', 'active-late', 'active-absent', 'active-excused');
        });

        const activeLabel = radio.closest('.status-pill-label');
        if (radio.value === 'present') activeLabel.classList.add('active-present');
        if (radio.value === 'late') activeLabel.classList.add('active-late');
        if (radio.value === 'absent') activeLabel.classList.add('active-absent');
        if (radio.value === 'excused') activeLabel.classList.add('active-excused');

        recalculateCounters();
    }

    function recalculateCounters() {
        let present = 0, late = 0, absent = 0, excused = 0;
        
        document.querySelectorAll('input[type="radio"]:checked').forEach(r => {
            if (r.value === 'present') present++;
            else if (r.value === 'late') late++;
            else if (r.value === 'absent') absent++;
            else if (r.value === 'excused') excused++;
        });

        const elPresent = document.getElementById('counter_present');
        const elLate = document.getElementById('counter_late');
        const elAbsent = document.getElementById('counter_absent');
        const elExcused = document.getElementById('counter_excused');

        if (elPresent) elPresent.textContent = present;
        if (elLate) elLate.textContent = late;
        if (elAbsent) elAbsent.textContent = absent;
        if (elExcused) elExcused.textContent = excused;

        // Update mobile sticky tally
        const elStickyMain = document.getElementById('sticky_summary_main');
        if (elStickyMain) {
            elStickyMain.textContent = `${present} Present • ${late} Late • ${absent} Absent`;
        }
    }

    document.getElementById('btn_mark_all_present')?.addEventListener('click', function() {
        document.querySelectorAll('input[type="radio"][value="present"]').forEach(r => {
            r.checked = true;
            updatePillStyle(r);
        });
    });

    // Re-initialize Lucide icons if available
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endsection
