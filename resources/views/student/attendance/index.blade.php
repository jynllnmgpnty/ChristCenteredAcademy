@extends('layouts.dashboard')

@section('title', 'My Attendance - Student Portal')
@section('page_title', 'My Attendance Monitoring')

@section('content')
<style>
    .student-att-container {
        display: flex;
        flex-direction: column;
        gap: 22px;
    }

    /* ─── Today's Status Banner ─── */
    .today-status-card {
        border-radius: 16px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.03);
    }

    .status-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    /* ─── Overview Stats Grid ─── */
    .att-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 14px;
    }

    .att-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }

    .att-stat-val {
        font-size: 1.6rem;
        font-weight: 800;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        margin-top: 4px;
        line-height: 1.1;
    }

    .att-stat-lbl {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.05em;
    }

    /* ─── Main Card ─── */
    .att-main-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.03);
    }

    /* Calendar Grid */
    .cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 8px;
        margin-top: 14px;
    }

    @media (max-width: 640px) {
        .cal-grid {
            gap: 4px;
        }
    }

    .cal-day-header {
        text-align: center;
        font-size: 0.72rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        padding-bottom: 6px;
    }

    .cal-day-cell {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 8px 6px;
        min-height: 58px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        transition: all 0.15s ease;
    }

    .cal-day-cell.weekend {
        background: #f8fafc;
        border-color: #f1f5f9;
        opacity: 0.6;
    }

    .cal-day-cell.is-today {
        border-color: #07095a;
        border-width: 2px;
    }

    .cal-day-num {
        font-size: 0.8rem;
        font-weight: 800;
        color: #1e293b;
    }

    .cal-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-top: 4px;
    }

    /* Table styles */
    .att-history-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.86rem;
        margin-top: 16px;
    }

    .att-history-table th {
        background: #f8fafc;
        color: #07095a;
        font-weight: 800;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 12px 16px;
        border-bottom: 2px solid #e2e8f0;
        text-align: left;
    }

    .att-history-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    /* Print Styles */
    @media print {
        .portal-bnav, .portal-scrim, .portal-sheet, .portal-bottom-nav, .bottom-nav,
        .sidebar, .sidebar-overlay, .topbar, .app-header, header, footer, #studentMonthForm,
        .no-print {
            display: none !important;
            visibility: hidden !important;
        }
        body {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
        }
        .student-att-container {
            padding: 0 !important;
            gap: 12px !important;
        }
        .today-status-card, .att-stat-card, .att-main-card {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
        }
    }
</style>

<div class="student-att-container">
    {{-- HEADER --}}
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <h2 style="font-size: 1.45rem; font-weight: 800; color: #07095a; margin: 0 0 4px 0; font-family: 'Outfit', sans-serif;">
                My Attendance Monitoring
            </h2>
            <p style="margin: 0; color: #64748b; font-size: 0.85rem;">
                Keep track of your daily school presence, punctuality, and overall attendance standing.
            </p>
        </div>
    </div>

    @if(!$student)
        <div class="att-main-card" style="text-align: center; padding: 60px 20px;">
            <i data-lucide="user-x" style="width: 48px; height: 48px; color: #94a3b8; margin-bottom: 12px;"></i>
            <h4 style="color: #07095a; font-weight: 700; margin: 0 0 6px 0;">Student Record Not Found</h4>
            <p style="color: #64748b; font-size: 0.85rem; margin: 0;">
                Your account is not currently linked to an active student profile.
            </p>
        </div>
    @else
        {{-- TODAY'S LIVE STATUS CARD --}}
        @php
            $isNoClassToday = isset($todayClassInfo) && !$todayClassInfo['has_class'];
            $todayStatus = $todayAttendance ? $todayAttendance->status : ($isNoClassToday ? 'no_class' : 'unrecorded');
            $todayBadgeStyles = [
                'present'    => ['bg' => '#ecfdf5', 'border' => '#a7f3d0', 'color' => '#065f46', 'text' => 'You are marked Present today', 'icon' => 'check-circle'],
                'late'       => ['bg' => '#fffbeb', 'border' => '#fde68a', 'color' => '#92400e', 'text' => 'You are marked Late / Tardy today', 'icon' => 'clock'],
                'absent'     => ['bg' => '#fef2f2', 'border' => '#fecaca', 'color' => '#991b1b', 'text' => 'You are marked Absent today', 'icon' => 'alert-circle'],
                'excused'    => ['bg' => '#f5f3ff', 'border' => '#ddd6fe', 'color' => '#5b21b6', 'text' => 'You are Excused from classes today', 'icon' => 'shield-check'],
                'no_class'   => ['bg' => '#f1f5f9', 'border' => '#cbd5e1', 'color' => '#475569', 'text' => $todayClassInfo['description'] ?? 'No Classes Scheduled Today', 'icon' => 'calendar-off'],
                'unrecorded' => ['bg' => '#f8fafc', 'border' => '#e2e8f0', 'color' => '#475569', 'text' => 'Attendance In Progress', 'icon' => 'calendar'],
            ];
            $tStyle = $todayBadgeStyles[$todayStatus] ?? $todayBadgeStyles['unrecorded'];
        @endphp

        <div class="today-status-card" style="background: {{ $tStyle['bg'] }}; border: 1.5px solid {{ $tStyle['border'] }};">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #ffffff; display: flex; align-items: center; justify-content: center; color: {{ $tStyle['color'] }}; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <i data-lucide="{{ $tStyle['icon'] }}" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: {{ $tStyle['color'] }}; letter-spacing: 0.05em;">
                        Today's Attendance &bull; {{ \Carbon\Carbon::today()->format('l, F d, Y') }}
                    </div>
                    <div style="font-size: 1.15rem; font-weight: 800; color: {{ $tStyle['color'] }}; font-family: 'Outfit', sans-serif;">
                        {{ $tStyle['text'] }}
                    </div>
                    @if($todayAttendance && $todayAttendance->remarks)
                        <div style="font-size: 0.8rem; color: {{ $tStyle['color'] }}; margin-top: 2px;">
                            <strong>Note:</strong> {{ $todayAttendance->remarks }}
                        </div>
                    @endif
                    @if(!empty($scheduledDays))
                        <div style="font-size: 0.75rem; color: #64748b; font-weight: 700; margin-top: 4px;">
                            Class Timetable: <strong>{{ implode(', ', $scheduledDays) }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <span class="status-badge-pill" style="background: #ffffff; color: {{ $tStyle['color'] }}; border: 1px solid {{ $tStyle['border'] }};">
                    {{ $todayAttendance ? ucfirst($todayStatus) : ($isNoClassToday ? ($todayClassInfo['reason'] === 'holiday' ? 'Holiday' : 'No Class') : 'In Progress') }}
                </span>
            </div>
        </div>

        {{-- ATTENDANCE METRICS OVERVIEW --}}
        <div class="att-stats-grid">
            <div class="att-stat-card" style="border-left: 4px solid #07095a;">
                <div class="att-stat-lbl">Attendance Rate</div>
                <div class="att-stat-val" style="color: #07095a;">
                    {{ $overallStats['attendance_rate'] }}%
                </div>
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                    School Year Standing
                </div>
            </div>

            <div class="att-stat-card" style="border-left: 4px solid #059669;">
                <div class="att-stat-lbl">Days Present</div>
                <div class="att-stat-val" style="color: #059669;">
                    {{ $overallStats['present'] }}
                </div>
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                    Attended on time
                </div>
            </div>

            <div class="att-stat-card" style="border-left: 4px solid #d97706;">
                <div class="att-stat-lbl">Days Late / Tardy</div>
                <div class="att-stat-val" style="color: #d97706;">
                    {{ $overallStats['late'] }}
                </div>
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                    Late arrivals
                </div>
            </div>

            <div class="att-stat-card" style="border-left: 4px solid #cf0707;">
                <div class="att-stat-lbl">Days Absent</div>
                <div class="att-stat-val" style="color: #cf0707;">
                    {{ $overallStats['absent'] }}
                </div>
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                    Missed class days
                </div>
            </div>

            <div class="att-stat-card" style="border-left: 4px solid #7c3aed;">
                <div class="att-stat-lbl">Days Excused</div>
                <div class="att-stat-val" style="color: #7c3aed;">
                    {{ $overallStats['excused'] }}
                </div>
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                    Approved excuses
                </div>
            </div>
        </div>

        {{-- MONTHLY CALENDAR & HISTORY LOG --}}
        <div class="att-main-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #07095a; margin: 0 0 2px 0;">
                        Monthly Calendar & History
                    </h3>
                    <p style="margin: 0; font-size: 0.8rem; color: #64748b;">
                        Showing record for: <strong>{{ $monthStats['month_label'] }}</strong>
                    </p>
                </div>

                {{-- Month Selector Form --}}
                <form method="GET" action="{{ route('student.attendance.index') }}">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="month" name="month" value="{{ $selectedMonth }}" 
                               class="form-control" style="padding: 6px 12px; border-radius: 8px; border: 1.5px solid #cbd5e1; font-weight: 700; font-size: 0.84rem; color: #07095a;"
                               onchange="this.form.submit()">
                        <noscript><button type="submit" class="btn btn-navy btn-sm">Filter</button></noscript>
                    </div>
                </form>
            </div>

            {{-- CALENDAR HEATMAP GRID --}}
            <div style="margin-top: 16px;">
                <div class="cal-grid">
                    <div class="cal-day-header">Sun</div>
                    <div class="cal-day-header">Mon</div>
                    <div class="cal-day-header">Tue</div>
                    <div class="cal-day-header">Wed</div>
                    <div class="cal-day-header">Thu</div>
                    <div class="cal-day-header">Fri</div>
                    <div class="cal-day-header">Sat</div>

                    {{-- Empty offset cells --}}
                    @php
                        $startDayOfWeek = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->dayOfWeek;
                    @endphp
                    @for($i = 0; $i < $startDayOfWeek; $i++)
                        <div class="cal-day-cell" style="border: none; background: transparent;"></div>
                    @endfor

                    {{-- Month Days --}}
                    @foreach($calendarDays as $cDay)
                        @php
                            $rec = $cDay['record'];
                            $st = $rec ? $rec->status : null;
                            $isHol = $cDay['isHoliday'] ?? false;
                            $hasCls = $cDay['hasClass'] ?? (!$cDay['isWeekend']);
                            $isPast = !$cDay['isWeekend'] && !$cDay['isFuture'];

                            $dotColor = 'transparent';
                            $badgeLabel = '';
                            $cellTitle = \Carbon\Carbon::parse($cDay['date'])->format('M d, Y');

                            if ($st) {
                                $dotColor = match($st) {
                                    'present' => '#059669',
                                    'late'    => '#d97706',
                                    'absent'  => '#cf0707',
                                    'excused' => '#7c3aed',
                                    default   => '#475569'
                                };
                                $badgeLabel = ucfirst($st);
                                $cellTitle .= ' - ' . ucfirst($st);
                            } elseif ($isHol) {
                                $dotColor = '#d97706';
                                $badgeLabel = 'Holiday';
                                $cellTitle .= ' - Holiday: ' . ($cDay['holidayTitle'] ?? 'School Holiday');
                            } elseif (!$hasCls && !$cDay['isWeekend']) {
                                $dotColor = '#94a3b8';
                                $badgeLabel = 'No Class';
                                $cellTitle .= ' - No classes scheduled on ' . ($cDay['dayName'] ?? 'this day');
                            }
                        @endphp
                        <div class="cal-day-cell {{ $cDay['isWeekend'] ? 'weekend' : '' }} {{ $cDay['isToday'] ? 'is-today' : '' }}" 
                             title="{{ $cellTitle }}">
                            <div class="cal-day-num" style="{{ $cDay['isToday'] ? 'color: #07095a; font-weight: 900;' : '' }}">
                                {{ $cDay['day'] }}
                            </div>
                            @if($badgeLabel)
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 2px;">
                                    <div class="cal-status-dot" style="background: {{ $dotColor }};"></div>
                                    <span style="font-size: 0.62rem; font-weight: 800; color: {{ $dotColor }};">
                                        {{ $badgeLabel }}
                                    </span>
                                </div>
                            @elseif($isPast && $hasCls)
                                <span style="font-size: 0.62rem; color: #cbd5e1;">—</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Status Legend --}}
                <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; margin-top: 14px; font-size: 0.78rem; font-weight: 700; color: #64748b;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #059669;"></span> Present
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #d97706;"></span> Late / Tardy
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #cf0707;"></span> Absent
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #7c3aed;"></span> Excused
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span> No Class / Holiday
                    </div>
                </div>
            </div>

            {{-- DETAILED LOGS TABLE --}}
            <div style="margin-top: 28px;">
                <h4 style="font-size: 0.95rem; font-weight: 800; color: #07095a; margin: 0 0 10px 0;">
                    Daily Roll-Call Entries for {{ $monthStats['month_label'] }}
                </h4>

                @if($monthAttendances->isEmpty())
                    <div style="text-align: center; padding: 30px; color: #64748b; font-size: 0.85rem; background: #f8fafc; border-radius: 10px;">
                        No attendance roll-calls recorded for this month.
                    </div>
                @else
                    <div class="dashboard-table-wrap" style="border: none;">
                        <div class="desktop-table-view">
                            <table class="att-history-table">
                                <thead>
                                    <tr>
                                        <th style="width: 180px;">Date & Day</th>
                                        <th style="width: 140px;">Status</th>
                                        <th>Remarks / Notes</th>
                                        <th style="width: 180px;">Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthAttendances as $log)
                                        @php
                                            $badge = $log->status_badge_color;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div style="font-weight: 700; color: #07095a;">
                                                    {{ $log->attendance_date->format('M d, Y') }}
                                                </div>
                                                <div style="font-size: 0.75rem; color: #64748b;">
                                                    {{ $log->attendance_date->format('l') }}
                                                </div>
                                            </td>
                                            <td>
                                                <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.76rem; font-weight: 800; background: {{ $badge['bg'] }}; color: {{ $badge['text'] }}; border: 1px solid {{ $badge['border'] }};">
                                                    {{ $log->status_label }}
                                                </span>
                                            </td>
                                            <td style="color: #334155; font-size: 0.84rem;">
                                                {{ $log->remarks ?: '—' }}
                                            </td>
                                            <td style="color: #64748b; font-size: 0.82rem;">
                                                {{ $log->teacher?->name ?? 'Class Adviser' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile Cards View --}}
                        <div class="mobile-cards-view">
                            @foreach($monthAttendances as $log)
                                @php
                                    $badge = $log->status_badge_color;
                                @endphp
                                <div class="portal-card-record" style="margin-bottom: 10px; border-left: 3px solid {{ $badge['border'] }};">
                                    <div class="portal-card-header" style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                                        <div>
                                            <div style="font-weight: 800; color: #07095a; font-size: 0.92rem;">
                                                {{ $log->attendance_date->format('M d, Y') }}
                                            </div>
                                            <div style="font-size: 0.74rem; color: #64748b;">
                                                {{ $log->attendance_date->format('l') }}
                                            </div>
                                        </div>
                                        <div>
                                            <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 800; background: {{ $badge['bg'] }}; color: {{ $badge['text'] }}; border: 1px solid {{ $badge['border'] }};">
                                                {{ $log->status_label }}
                                            </span>
                                        </div>
                                    </div>

                                    @if($log->remarks)
                                        <div style="font-size: 0.78rem; color: #334155; background: #f8fafc; padding: 6px 10px; border-radius: 6px; margin-bottom: 6px; line-height: 1.35; word-break: break-word;">
                                            Note: {{ $log->remarks }}
                                        </div>
                                    @endif

                                    <div style="font-size: 0.72rem; color: #64748b; display: flex; justify-content: flex-end; align-items: center; gap: 4px;">
                                        <span>Adviser:</span>
                                        <strong style="color: #07095a;">{{ $log->teacher?->name ?? 'Class Adviser' }}</strong>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
