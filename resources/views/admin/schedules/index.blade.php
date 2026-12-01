@extends('layouts.dashboard')

@section('title', 'Manage Class Schedules - Admin')
@section('page_title', 'Class Schedules & Timetables')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Master Timetable</span>
            </div>
            <h1 class="admin-hero-title">Institutional Class Schedules</h1>
            <p class="admin-hero-subtitle">
                Configure day periods, time slots, and room locations to generate student and faculty class timetables.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.curriculum.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="layers" style="color: #ffde1b;"></i> <span>Unified Curriculum &amp; Schedule Hub</span>
            </a>
            <a href="{{ route('admin.assignments.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="clipboard-list" style="color: #ffde1b;"></i> <span>Teaching Loads</span>
            </a>
            <a href="{{ route('admin.schedules.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Add Class Schedule</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <form action="{{ route('admin.schedules.index') }}" method="GET" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div class="admin-search-box" style="flex: 2; min-width: 200px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none; z-index: 2;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search subject, teacher or room..." class="admin-search-input" data-auto-search="true">
            </div>

            <div style="flex: 1; min-width: 140px;">
                <select name="grade_level" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All Grade Levels</option>
                    @foreach($gradeLevels as $level)
                        <option value="{{ $level }}" {{ request('grade_level') == $level ? 'selected' : '' }}>{{ $level }}</option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 130px;">
                <select name="day_of_week" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All Days</option>
                    @foreach($daysOfWeek as $day)
                        <option value="{{ $day }}" {{ request('day_of_week') == $day ? 'selected' : '' }}>{{ $day }}</option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 150px;">
                <select name="school_year_id" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All School Years</option>
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ request('school_year_id') == $sy->id ? 'selected' : '' }}>
                            {{ $sy->name }}{{ $sy->is_current ? ' (Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; font-weight: 700;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'grade_level', 'day_of_week', 'school_year_id']))
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px;" title="Clear Filters">
                        <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Main Schedules Table --}}
    <div class="card" style="padding: 24px;">
        @if($schedules->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 820px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px;">Grade Level</th>
                                <th style="padding: 14px 16px;">Subject</th>
                                <th style="padding: 14px 16px;">Assigned Teacher</th>
                                <th style="padding: 14px 16px;">Day</th>
                                <th style="padding: 14px 16px;">Time Slot</th>
                                <th style="padding: 14px 16px;">Room</th>
                                <th style="padding: 14px 16px;">A.Y.</th>
                                <th style="padding: 14px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schedules as $sched)
                            @php
                                $assignment = $sched->subjectAssignment;
                                $subjName = $assignment?->subject?->name ?? 'N/A';
                                $teacherUser = $assignment?->teacher;
                                $teacherName = $teacherUser?->name ?? 'TBA';
                                $teacherAvatar = $teacherUser?->avatar_url;
                                $gradeLevel = $assignment?->grade_level ?? 'N/A';
                                $syName = $assignment?->schoolYear?->name ?? 'Current';
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15);">
                                        {{ $gradeLevel }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; font-weight: 800; color: #07095a;">
                                    {{ $subjName }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="width: 28px; height: 28px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800; flex-shrink: 0; overflow: hidden;">
                                            @if($teacherAvatar)
                                                <img src="{{ $teacherAvatar }}" alt="{{ $teacherName }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                                            @else
                                                {{ strtoupper(substr($teacherName, 0, 1)) }}
                                            @endif
                                        </div>
                                        <span style="font-weight: 700; color: #1e293b;">{{ $teacherName }}</span>
                                    </div>
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: #f8fafc; color: #334155; border: 1px solid #cbd5e1;">
                                        <i data-lucide="calendar" style="width: 12px; height: 12px; color: #cf0707;"></i>
                                        {{ $sched->day_of_week }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; font-weight: 800; color: #07095a;">
                                    {{ $sched->formatted_time }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span style="display: inline-flex; align-items: center; gap: 5px; color: #475569; font-weight: 600;">
                                        <i data-lucide="map-pin" style="width: 13px; height: 13px; color: #b45309;"></i>
                                        {{ $sched->room ?? 'Room 201' }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; font-size: 0.82rem; color: #64748b; font-weight: 600;">
                                    {{ $syName }}
                                </td>
                                <td style="padding: 14px 16px; text-align: right; white-space: nowrap;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('admin.schedules.edit', $sched) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.schedules.destroy', $sched) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Are you sure you want to remove this schedule slot?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 10px; font-size: 0.78rem; font-weight: 700; border-radius: 8px;">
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
                <div class="mobile-cards-view">
                    @foreach($schedules as $sched)
                    @php
                        $assignment = $sched->subjectAssignment;
                        $subjName = $assignment?->subject?->name ?? 'N/A';
                        $teacherUser = $assignment?->teacher;
                        $teacherName = $teacherUser?->name ?? 'TBA';
                        $teacherAvatar = $teacherUser?->avatar_url;
                        $gradeLevel = $assignment?->grade_level ?? 'N/A';
                        $syName = $assignment?->schoolYear?->name ?? 'Current';
                    @endphp
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #07095a;">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 10px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 1rem; line-height: 1.3; word-break: break-word;">{{ $subjName }}</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px;">
                                    <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; font-size: 0.72rem;">
                                        {{ $gradeLevel }}
                                    </span>
                                    <span class="admin-badge" style="background: #f8fafc; color: #334155; border: 1px solid #cbd5e1; font-size: 0.72rem;">
                                        <i data-lucide="calendar" style="width: 11px; height: 11px; color: #cf0707;"></i>
                                        {{ $sched->day_of_week }}
                                    </span>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">{{ $syName }}</span>
                            </div>
                        </div>

                        <div class="portal-card-meta-grid" style="display: grid; grid-template-columns: 1fr; gap: 8px; margin-bottom: 12px; font-size: 0.85rem; background: #f8fafc; padding: 10px; border-radius: 8px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 800; flex-shrink: 0; overflow: hidden;">
                                    @if($teacherAvatar)
                                        <img src="{{ $teacherAvatar }}" alt="{{ $teacherName }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                                    @else
                                        {{ strtoupper(substr($teacherName, 0, 1)) }}
                                    @endif
                                </div>
                                <span style="font-weight: 700; color: #1e293b;">{{ $teacherName }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: #07095a;">
                                    <i data-lucide="clock" style="width: 14px; height: 14px; color: #059669;"></i>
                                    {{ $sched->formatted_time }}
                                </div>
                                <div style="display: inline-flex; align-items: center; gap: 5px; color: #475569; font-weight: 600;">
                                    <i data-lucide="map-pin" style="width: 13px; height: 13px; color: #b45309;"></i>
                                    {{ $sched->room ?? 'Room 201' }}
                                </div>
                            </div>
                        </div>

                        <div class="portal-card-actions" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            <a href="{{ route('admin.schedules.edit', $sched) }}" class="btn btn-gold btn-sm" style="padding: 6px 14px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                            </a>
                            <form action="{{ route('admin.schedules.destroy', $sched) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Are you sure you want to remove this schedule slot?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 10px; font-size: 0.78rem; font-weight: 700; border-radius: 8px;" title="Delete">
                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div style="margin-top: 20px;">
                {{ $schedules->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="calendar-x" style="width: 48px; height: 48px; opacity: 0.5; margin-bottom: 8px;"></i>
                <h4 style="color: #07095a; margin: 0 0 6px 0; font-weight: 800;">No Class Schedules Found</h4>
                <p style="color: #64748b; margin: 0 0 16px 0; font-size: 0.88rem;">
                    No schedule slots match your search or filter criteria. Click below to add one.
                </p>
                <a href="{{ route('admin.schedules.create') }}" class="btn btn-gold btn-sm" style="font-weight: 800;">
                    <i data-lucide="plus" style="width: 14px; height: 14px;"></i> Add Class Schedule
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
