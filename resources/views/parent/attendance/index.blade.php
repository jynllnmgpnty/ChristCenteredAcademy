@extends('layouts.dashboard')

@section('title', 'Student Attendance Monitoring - Parent Portal')
@section('page_title', 'Student Attendance Monitoring')

@section('content')
<style>
/* ==========================================================================
   CCA PARENT ATTENDANCE MONITORING — CARD STRUCTURE & RESPONSIVE LAYOUT
   Preserves CCA brand aesthetics while matching modern card structure & responsiveness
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

.parent-att-container {
    display: flex;
    flex-direction: column;
    gap: 22px;
    padding-bottom: 24px;
}

/* ─── Heading ─── */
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

/* ─── Child Switcher Tabs (Parent Specific) ─── */
.child-switcher-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    overflow-x: auto;
    padding-bottom: 6px;
    -webkit-overflow-scrolling: touch;
}
.child-tab-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    background: #ffffff;
    border: 1.5px solid var(--line);
    border-radius: 14px;
    text-decoration: none;
    color: #334155;
    font-weight: 700;
    font-size: 0.88rem;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.03);
    white-space: nowrap;
    flex-shrink: 0;
}
.child-tab-btn:hover {
    border-color: var(--navy);
    color: var(--navy);
    transform: translateY(-1px);
}
.child-tab-btn.active {
    background: var(--navy);
    border-color: var(--navy);
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);
}
.child-avatar-pill {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(255, 222, 27, 0.2);
    color: var(--navy);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.78rem;
    overflow: hidden;
    flex-shrink: 0;
}
.child-avatar-pill img {
    width: 100%;
    height: 100%;
    border-radius: 8px;
    object-fit: cover;
    display: block;
}
.child-tab-btn.active .child-avatar-pill {
    background: var(--yellow);
    color: var(--navy);
}

/* ─── Today's Attendance Banner Card ─── */
.today {
    background: #ffffff;
    border: 1.5px solid var(--line);
    border-radius: 20px;
    padding: 22px 28px;
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
}
.today .ic {
    flex: 0 0 54px;
    height: 54px;
    border-radius: 16px;
    background: var(--soft);
    color: var(--navy);
    display: grid;
    place-items: center;
    box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
    border: 1px solid var(--line);
}
.today .ic svg {
    width: 26px;
    height: 26px;
}
.today .txt {
    flex: 1 1 240px;
    min-width: 0;
}
.today small {
    display: block;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #36415f;
    text-transform: uppercase;
}
.today h2 {
    margin: 4px 0 0;
    font-size: 22px;
    font-weight: 800;
    color: var(--navy);
    letter-spacing: -0.01em;
    font-family: 'Outfit', sans-serif;
}
.today p.note {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--muted);
}
.status-pill {
    height: 42px;
    padding: 0 22px;
    border-radius: 21px;
    background: #ffffff;
    border: 1.5px solid var(--line);
    font-weight: 800;
    font-size: 13px;
    letter-spacing: 0.8px;
    color: #36415f;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-transform: uppercase;
}
.status-pill.present    { color: var(--present); border-color: #a7f3d0; background: #ecfdf5; }
.status-pill.late       { color: var(--late);    border-color: #fde68a; background: #fffbeb; }
.status-pill.absent     { color: var(--absent);  border-color: #fecaca; background: #fef2f2; }
.status-pill.excused    { color: var(--excused); border-color: #ddd6fe; background: #f5f3ff; }
.status-pill.unrecorded { color: #64748b;        border-color: #e2e8f0; background: #f8fafc; }

/* ─── Overview Stats Grid ─── */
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
    padding: 20px 22px;
    box-shadow: 0 2px 8px rgba(7, 9, 90, 0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(7, 9, 90, 0.07);
}
.stat small {
    display: block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.9px;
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
    opacity: 0.92;
    font-weight: 500;
}
.stat.rate    { --c: var(--navy); }
.stat.rate p  { color: var(--muted); }
.stat.present { --c: var(--present); }
.stat.late    { --c: var(--late); }
.stat.absent  { --c: var(--absent); }
.stat.excused { --c: var(--excused); }

/* ─── Calendar Main Card ─── */
.cal-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 20px;
    padding: 26px 28px;
    box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
}
.cal-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--line);
}
.cal-head h3 {
    margin: 0 0 4px;
    font-size: 19px;
    font-weight: 800;
    color: var(--navy);
    letter-spacing: -0.01em;
}
.cal-head p {
    margin: 0;
    font-size: 14px;
    color: var(--muted);
}
.cal-head p b {
    color: var(--navy-text);
}
.month-pick {
    height: 44px;
    padding: 0 16px;
    border: 1.5px solid #dfe3f1;
    border-radius: 12px;
    background: #ffffff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    color: var(--navy-text);
    outline: none;
    transition: all 0.2s ease;
}
.month-pick:focus {
    border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
}

/* Calendar Heatmap Grid */
.cal {
    margin-top: 20px;
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 8px;
}
.dow {
    text-align: center;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #36415f;
    padding: 8px 0 12px;
}
.cell {
    min-height: 70px;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #ffffff;
    padding: 10px 6px 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    font-size: 14px;
    font-weight: 700;
    position: relative;
    transition: all 0.15s ease;
}
.cell.blank {
    border: 0;
    background: transparent;
}
.cell.weekend {
    background: #f8fafc;
    border-color: #f1f5f9;
    color: #94a3b8;
}
.cell.today {
    border: 2px solid var(--navy);
    background: #f3f5fc;
    color: var(--navy);
}
.cell .mark {
    font-size: 11px;
    font-weight: 800;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
}
.cell.present .mark { color: var(--present); }
.cell.late .mark    { color: var(--late); }
.cell.absent .mark  { color: var(--absent); }
.cell.excused .mark { color: var(--excused); }
.cell.holiday .mark { color: #b45309; }
.cell.no-class .mark { color: #94a3b8; font-size: 10px; }

.cell.present { background: #f0fdf4; border-color: #bbf7d0; }
.cell.late    { background: #fffbeb; border-color: #fde68a; }
.cell.absent  { background: #fef2f2; border-color: #fecaca; }
.cell.excused { background: #f5f3ff; border-color: #ddd6fe; }
.cell.holiday { background: #fefce8; border-color: #fef08a; color: #854d0e; }
.cell.no-class { background: #f8fafc; border-color: #e2e8f0; color: #94a3b8; }

.status-pill.no-class, .status-pill.holiday {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #475569;
}

.cell .mark .dot {
    display: none;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

/* Legend */
.legend {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px 24px;
    margin: 22px 0 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--muted);
}
.legend span {
    display: flex;
    align-items: center;
    gap: 8px;
}
.legend i {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: block;
}

/* ─── Roll-Call Entries (Card List Structure) ─── */
.rollcall {
    margin-top: 26px;
}
.rollcall h4 {
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 800;
    color: var(--navy);
    letter-spacing: -0.01em;
}
.empty {
    background: var(--soft);
    border-radius: 14px;
    padding: 36px 20px;
    text-align: center;
    color: var(--muted);
    font-size: 15px;
}
.entries {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.entry {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 18px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(7, 9, 90, 0.02);
    transition: all 0.15s ease;
}
.entry:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 8px rgba(7, 9, 90, 0.05);
}
.entry .d {
    flex: 0 0 60px;
    text-align: center;
    line-height: 1.1;
}
.entry .d b {
    display: block;
    font-size: 22px;
    font-weight: 800;
    color: var(--navy);
}
.entry .d span {
    font-size: 11px;
    font-weight: 800;
    color: var(--muted);
    letter-spacing: 0.8px;
}
.entry .info {
    flex: 1;
    min-width: 0;
    font-size: 13px;
    color: var(--muted);
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.entry .info b {
    display: block;
    font-size: 15px;
    color: var(--navy-text);
}
.entry .info span {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.tag {
    padding: 6px 14px;
    border-radius: 14px;
    font-size: 12px;
    font-weight: 800;
    color: #ffffff;
    background: var(--sc);
    flex-shrink: 0;
}
.tag.present { --sc: var(--present); }
.tag.late    { --sc: var(--late); }
.tag.absent  { --sc: var(--absent); }
.tag.excused { --sc: var(--excused); }
.tag.unrecorded { --sc: #64748b; }

/* ==========================================================================
   RESPONSIVE BREAKPOINTS (Tablet ≤ 1100px & Mobile ≤ 720px)
   Copied directly from the provided responsive architecture specification
   ========================================================================== */

/* Tablet (≤ 1100px): 6-column stats grid */
@media (max-width: 1100px) {
    .att-heading h1 { font-size: 24px; }
    .stats {
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 14px;
    }
    .stats .stat.rate    { grid-column: span 3; }
    .stats .stat.present { grid-column: span 3; }
    .stats .stat.late,
    .stats .stat.absent,
    .stats .stat.excused { grid-column: span 2; }
    .cal-card { padding: 22px 20px; }
    .cell { min-height: 64px; }
}

/* Mobile (≤ 720px): 2-column stats grid + compact calendar dots + mobile clearance */
@media (max-width: 720px) {
    .parent-att-container {
        gap: 16px;
        padding-bottom: calc(85px + env(safe-area-inset-bottom, 0px)); /* Clear mobile portal bottom nav */
    }
    .att-heading h1 { font-size: 21px; }
    .att-heading p  { font-size: 13px; line-height: 1.4; }

    /* Today banner mobile */
    .today { padding: 16px; border-radius: 18px; gap: 14px; }
    .today .ic { flex-basis: 46px; height: 46px; border-radius: 13px; }
    .today .ic svg { width: 22px; height: 22px; }
    .today small { font-size: 11px; letter-spacing: 0.6px; }
    .today h2 { font-size: 18px; }
    .status-pill { height: 36px; padding: 0 16px; font-size: 12px; }

    /* Stats mobile: 2-column layout; Rate spans full 2 columns */
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .stats .stat.rate {
        grid-column: 1 / -1;
    }
    .stats .stat.present,
    .stats .stat.late,
    .stats .stat.absent,
    .stats .stat.excused {
        grid-column: auto;
    }
    .stat { padding: 16px 16px 14px; border-radius: 16px; }
    .stat small { font-size: 11px; letter-spacing: 0.8px; }
    .stat .num { font-size: 28px; margin: 8px 0 6px; }
    .stat p { font-size: 12px; }

    /* Calendar mobile */
    .cal-card { padding: 18px 14px 22px; border-radius: 18px; }
    .cal-head { padding-bottom: 14px; gap: 12px; }
    .cal-head h3 { font-size: 17px; }
    .cal-head p { font-size: 13px; }
    #monthForm { width: 100%; }
    .month-pick { width: 100%; }

    .cal { gap: 4px; margin-top: 14px; }
    .dow { font-size: 11px; letter-spacing: 0; padding: 6px 0 8px; }
    .cell {
        min-height: 50px;
        padding: 6px 2px 5px;
        border-radius: 10px;
        font-size: 13px;
        gap: 2px;
    }
    /* Hide text labels, display neat color dot marks on small screens */
    .cell .mark .txt { display: none; }
    .cell .mark .dot { display: block; }
    .cell.today { border-width: 2px; }

    .legend { gap: 8px 16px; font-size: 12px; }

    /* Rollcall mobile */
    .rollcall h4 { font-size: 16px; }
    .empty { padding: 32px 16px; font-size: 14px; }
    .entry { padding: 12px 14px; gap: 12px; }
    .entry .d { flex-basis: 48px; }
    .entry .d b { font-size: 19px; }
    .entry .info b { font-size: 14px; }
    .entry .info span { font-size: 12px; }
    .tag { font-size: 11px; padding: 5px 10px; }
}

@media (max-width: 380px) {
    .cell { min-height: 44px; font-size: 12px; }
}

/* Print Styles */
@media print {
    .child-switcher-bar, #monthForm, .portal-bnav, .portal-scrim, .portal-sheet,
    .portal-bottom-nav, .bottom-nav, .sidebar, .sidebar-overlay, .topbar, .app-header,
    header, footer, .no-print {
        display: none !important;
        visibility: hidden !important;
    }
    body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
    }
    .parent-att-container {
        padding: 0 !important;
        gap: 12px !important;
    }
    .today, .cal-card, .stat {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
    }
}
</style>

<div class="parent-att-container">
    {{-- ─── Heading ─── --}}
    <div class="att-heading">
        <h1>Student Attendance Monitoring</h1>
        <p>Official daily roll-call records and transparency tracking for your enrolled children.</p>
    </div>

    @if($students->isEmpty())
        <div class="cal-card" style="text-align: center; padding: 60px 20px;">
            <i data-lucide="user-x" style="width: 48px; height: 48px; color: #94a3b8; margin-bottom: 12px;"></i>
            <h4 style="color: var(--navy); font-weight: 800; font-size: 18px; margin: 0 0 6px 0;">No Children Linked</h4>
            <p style="color: var(--muted); font-size: 14px; margin: 0;">
                There are currently no student records linked to your parent account. Please contact the Admissions Office or Registrar.
            </p>
        </div>
    @else
        {{-- ─── Child Switcher Tabs (for parents with multiple children) ─── --}}
        @if($students->count() > 1)
            <div class="child-switcher-bar">
                <span style="font-size: 0.78rem; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px;">
                    Select Child:
                </span>
                @foreach($students as $c)
                    @php
                        $cActive = ($student && $student->id === $c->id);
                        $middle = !empty($c->middle_name) ? ' ' . strtoupper(substr(trim($c->middle_name), 0, 1)) . '.' : '';
                        $cName = trim($c->first_name . $middle . ' ' . $c->last_name);
                        if(empty($cName)) $cName = $c->user?->name ?? 'Child #' . $c->id;
                    @endphp
                    <a href="{{ route('parent.attendance.index', ['student_id' => $c->id, 'month' => $selectedMonth]) }}" 
                       class="child-tab-btn {{ $cActive ? 'active' : '' }}">
                        <div class="child-avatar-pill">
                            @if($c->avatar_url)
                                <img src="{{ $c->avatar_url }}" alt="{{ $cName }}">
                            @else
                                {{ $c->initials }}
                            @endif
                        </div>
                        <div>
                            <div>{{ $cName }}</div>
                            <div style="font-size: 0.72rem; opacity: 0.85; font-weight: 600;">
                                {{ $c->grade_level }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ─── Today's Live Attendance Banner Card ─── --}}
        @php
            $isNoClassToday = isset($todayClassInfo) && !$todayClassInfo['has_class'];
            $todayStatus = $todayAttendance ? $todayAttendance->status : ($isNoClassToday ? 'no-class' : 'unrecorded');
            $todayLabel = $todayAttendance ? $todayAttendance->status_label : ($isNoClassToday ? $todayClassInfo['description'] : 'Attendance In Progress');
            $todayPillText = $todayAttendance ? strtoupper($todayAttendance->status) : ($isNoClassToday ? ($todayClassInfo['reason'] === 'holiday' ? 'HOLIDAY' : 'NO CLASS') : 'IN PROGRESS');
            $todayIcon = match($todayStatus) {
                'present'    => 'check-circle',
                'late'       => 'clock',
                'absent'     => 'alert-circle',
                'excused'    => 'shield-check',
                'no-class'   => 'calendar-off',
                default      => 'calendar',
            };
        @endphp

        <section class="today" aria-label="Today's attendance">
            <span class="ic">
                <i data-lucide="{{ $todayIcon }}" style="width: 24px; height: 24px;"></i>
            </span>
            <div class="txt">
                <small>TODAY'S ATTENDANCE &bull; {{ strtoupper(\Carbon\Carbon::today()->format('l, F d, Y')) }}</small>
                <h2>{{ $todayLabel }}</h2>
                @if($todayAttendance && $todayAttendance->remarks)
                    <p class="note"><strong>Note:</strong> {{ $todayAttendance->remarks }}</p>
                @endif
                @if(!empty($scheduledDays))
                    <div style="font-size: 0.78rem; font-weight: 700; color: #475569; background: #f1f5f9; padding: 4px 10px; border-radius: 8px; margin-top: 6px; display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="calendar" style="width: 14px; height: 14px; color: var(--navy);"></i>
                        <span>Class Timetable: <strong>{{ implode(', ', $scheduledDays) }}</strong></span>
                    </div>
                @endif
            </div>
            <span class="status-pill {{ $todayStatus }}">{{ $todayPillText }}</span>
        </section>

        {{-- ─── Overview Stats Grid (Responsive 5 / 6 / 2 columns) ─── --}}
        <section class="stats" aria-label="Attendance summary">
            <article class="stat rate">
                <small>ATTENDANCE RATE</small>
                <div class="num">{{ $overallStats['attendance_rate'] }}%</div>
                <p>School Year Standing</p>
            </article>

            <article class="stat present">
                <small>DAYS PRESENT</small>
                <div class="num">{{ $overallStats['present'] }}</div>
                <p>Days attended on time</p>
            </article>

            <article class="stat late">
                <small>DAYS LATE / TARDY</small>
                <div class="num">{{ $overallStats['late'] }}</div>
                <p>Arrived past roll-call</p>
            </article>

            <article class="stat absent">
                <small>DAYS ABSENT</small>
                <div class="num">{{ $overallStats['absent'] }}</div>
                <p>Unattended school days</p>
            </article>

            <article class="stat excused">
                <small>DAYS EXCUSED</small>
                <div class="num">{{ $overallStats['excused'] }}</div>
                <p>Excused with notice</p>
            </article>
        </section>

        {{-- ─── Monthly Calendar & History Card ─── --}}
        <section class="cal-card">
            {{-- Calendar Card Header & Month Picker --}}
            <div class="cal-head">
                <div>
                    <h3>Monthly Attendance Calendar &amp; History</h3>
                    <p>Showing record for: <b>{{ $monthStats['month_label'] }}</b></p>
                </div>

                {{-- Month Filter --}}
                <form method="GET" action="{{ route('parent.attendance.index') }}" id="monthForm">
                    @if($student)
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                    @endif
                    <input type="month" name="month" id="monthPick" value="{{ $selectedMonth }}" 
                           class="month-pick" onchange="this.form.submit()">
                </form>
            </div>

            {{-- 7-Column Calendar Heatmap Grid --}}
            <div class="cal" id="cal">
                <div class="dow">SUN</div>
                <div class="dow">MON</div>
                <div class="dow">TUE</div>
                <div class="dow">WED</div>
                <div class="dow">THU</div>
                <div class="dow">FRI</div>
                <div class="dow">SAT</div>

                {{-- Empty offset cells --}}
                @php
                    $startDayOfWeek = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->dayOfWeek;
                @endphp
                @for($i = 0; $i < $startDayOfWeek; $i++)
                    <div class="cell blank"></div>
                @endfor

                {{-- Days of the month --}}
                @foreach($calendarDays as $cDay)
                    @php
                        $rec = $cDay['record'];
                        $st = $rec ? $rec->status : null;
                        $isWk = $cDay['isWeekend'];
                        $isTd = $cDay['isToday'];
                        $isHol = $cDay['isHoliday'] ?? false;
                        $hasCls = $cDay['hasClass'] ?? (!$isWk);
                        $isPast = !$isWk && !$cDay['isFuture'];

                        $cellClass = '';
                        $cellTitle = \Carbon\Carbon::parse($cDay['date'])->format('M d, Y');
                        $cellMarkText = '';
                        $cellMarkDotColor = '';

                        if ($st) {
                            $cellClass = $st;
                            $cellTitle .= ' - ' . ucfirst($st);
                            $cellMarkText = match($st) {
                                'present' => 'Present',
                                'late'    => 'Late',
                                'absent'  => 'Absent',
                                'excused' => 'Excused',
                                default   => ucfirst($st),
                            };
                        } elseif ($isHol) {
                            $cellClass = 'holiday';
                            $cellTitle .= ' - Holiday: ' . ($cDay['holidayTitle'] ?? 'School Holiday');
                            $cellMarkText = 'Holiday';
                            $cellMarkDotColor = '#d97706';
                        } elseif (!$hasCls && !$isWk) {
                            $cellClass = 'no-class';
                            $cellTitle .= ' - No classes scheduled for ' . ($student->grade_level ?? 'Grade') . ' on ' . ($cDay['dayName'] ?? 'this day');
                            $cellMarkText = 'No Class';
                            $cellMarkDotColor = '#94a3b8';
                        } elseif ($isWk) {
                            $cellClass = 'weekend';
                        } elseif ($isPast && $hasCls) {
                            $cellMarkText = '—';
                        }
                    @endphp
                    <div class="cell {{ $isWk ? 'weekend' : '' }} {{ $isTd ? 'today' : '' }} {{ $cellClass }}"
                         title="{{ $cellTitle }}">
                        <span>{{ $cDay['day'] }}</span>
                        @if($cellMarkText)
                            <span class="mark">
                                <span class="txt">{{ $cellMarkText }}</span>
                                <i class="dot" @if($cellMarkDotColor) style="background: {{ $cellMarkDotColor }};" @endif></i>
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Status Legend --}}
            <div class="legend" aria-label="Legend">
                <span><i style="background: var(--present);"></i>Present</span>
                <span><i style="background: var(--late);"></i>Late / Tardy</span>
                <span><i style="background: var(--absent);"></i>Absent</span>
                <span><i style="background: var(--excused);"></i>Excused</span>
                <span><i style="background: #f1f5f9; border: 1.5px solid #94a3b8;"></i>No Class / Holiday</span>
            </div>

            {{-- ─── Daily Roll-Call Entries (Card List Structure) ─── --}}
            <div class="rollcall">
                <h4>Daily Roll-Call Entries for {{ $monthStats['month_label'] }}</h4>
                @if($monthAttendances->isEmpty())
                    <div class="empty">No attendance roll-calls recorded for this month.</div>
                @else
                    <ul class="entries">
                        @foreach($monthAttendances as $log)
                            @php
                                $sc = match($log->status) {
                                    'present' => 'present',
                                    'late'    => 'late',
                                    'absent'  => 'absent',
                                    'excused' => 'excused',
                                    default   => 'unrecorded',
                                };
                            @endphp
                            <li class="entry">
                                <div class="d">
                                    <b>{{ $log->attendance_date->format('d') }}</b>
                                    <span>{{ strtoupper($log->attendance_date->format('D')) }}</span>
                                </div>
                                <div class="info">
                                    <b>{{ $log->status_label }}</b>
                                    <span>{{ $log->remarks ?: ($log->teacher?->name ? 'Recorded by ' . $log->teacher->name : 'Recorded by class adviser') }}</span>
                                </div>
                                <span class="tag {{ $sc }}">{{ $log->status_label }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
