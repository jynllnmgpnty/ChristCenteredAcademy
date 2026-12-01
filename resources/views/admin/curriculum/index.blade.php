@extends('layouts.dashboard')

@section('title', 'Curriculum, Teaching Loads & Schedules - Admin')
@section('page_title', 'Curriculum & Timetable Hub')

@section('content')
<div style="display: flex; flex-direction: column; gap: 18px;">

    {{-- Top Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Unified 3-in-1 Academic Setup</span>
            </div>
            <h1 class="admin-hero-title">Curriculum, Teaching Loads &amp; Timetable Hub</h1>
            <p class="admin-hero-subtitle">
                Manage subjects, assign faculty teaching loads, and configure weekly class schedules in one unified workspace.
            </p>
        </div>
        <div class="admin-hero-actions">
            @if($schoolYears->count() > 1)
                <button type="button" onclick="openCurriculumModal('copyYearModal')" class="btn btn-hero-glass btn-sm">
                    <i data-lucide="copy" style="color: #ffde1b;"></i> <span>Clone Previous Year</span>
                </button>
            @endif
            <button type="button" onclick="openQuickSetupModal()" class="btn btn-hero-gold btn-sm">
                <i data-lucide="zap"></i> <span>+ Quick Setup</span>
            </button>
        </div>
    </div>

    {{-- Validation Errors Banner --}}
    @if($errors->any())
        <div class="alert-error" style="flex-direction: column; align-items: flex-start; gap: 6px;">
            <div style="display: flex; align-items: center; gap: 8px; font-weight: 800;">
                <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
                <span>Please resolve the following setup conflict or validation issue:</span>
            </div>
            <ul style="margin: 0; padding-left: 22px; font-size: 0.86rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="grid-responsive-4" style="gap: 14px;">
        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #07095a; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Subjects in View</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #07095a; line-height: 1.2; margin-top: 4px;">{{ $kpis['total_subjects'] }}</div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">{{ $selectedGrade ?: 'All Grade Levels' }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="book-open" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #2563eb; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Assigned Teaching Loads</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #1e40af; line-height: 1.2; margin-top: 4px;">
                    {{ $kpis['assigned_loads'] }} <span style="font-size: 0.85rem; font-weight: 600; color: #94a3b8;">/ {{ $kpis['total_subjects'] }}</span>
                </div>
                <div style="font-size: 0.74rem; color: {{ $kpis['unassigned'] > 0 ? '#d97706' : '#16a34a' }}; font-weight: 600; margin-top: 2px;">
                    {{ $kpis['unassigned'] > 0 ? "{$kpis['unassigned']} still unassigned" : 'All subjects have teachers' }}
                </div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="user-check" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #16a34a; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Scheduled Subjects</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #15803d; line-height: 1.2; margin-top: 4px;">
                    {{ $kpis['fully_scheduled'] }} <span style="font-size: 0.85rem; font-weight: 600; color: #94a34a;">({{ $kpis['total_slots'] }} slots)</span>
                </div>
                <div style="font-size: 0.74rem; color: {{ $kpis['needs_schedule'] > 0 ? '#d97706' : '#64748b' }}; font-weight: 600; margin-top: 2px;">
                    {{ $kpis['needs_schedule'] > 0 ? "{$kpis['needs_schedule']} load(s) need time slots" : 'Timetable slots configured' }}
                </div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="calendar-check" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #eab308; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Active School Year</div>
                <div style="font-size: 1.15rem; font-weight: 800; color: #07095a; line-height: 1.3; margin-top: 4px;">
                    {{ $selectedSy?->name ?? 'N/A' }}
                </div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                    {{ $teachers->count() }} Faculty Member(s) Available
                </div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #fefce8; color: #ca8a04; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="graduation-cap" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
    </div>

    {{-- Grade Level Tabs + View Mode Toggle --}}
    <div class="card" style="margin: 0; padding: 14px 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 12px;">
            {{-- Grade Level Pill Navigation --}}
            <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('admin.curriculum.index', ['school_year_id' => $selectedSyId, 'grade_level' => '', 'view' => $activeView]) }}"
                   style="text-decoration: none; padding: 7px 13px; border-radius: 999px; font-size: 0.79rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s; {{ $selectedGrade === '' ? 'background: #07095a; color: #ffffff; box-shadow: 0 3px 10px rgba(7,9,90,0.18);' : 'background: #f1f5f9; color: #334155;' }}">
                    <span>All Grades</span>
                    <span style="padding: 1px 7px; border-radius: 999px; font-size: 0.7rem; background: {{ $selectedGrade === '' ? 'rgba(255,222,27,0.22)' : '#e2e8f0' }}; color: {{ $selectedGrade === '' ? '#ffde1b' : '#475569' }};">{{ $totalCatalogCount }}</span>
                </a>
                @foreach($gradeLevels as $level)
                    @php
                        $isLevelActive = $selectedGrade === $level;
                        $cnt = $gradeCounts[$level] ?? 0;
                    @endphp
                    <a href="{{ route('admin.curriculum.index', ['school_year_id' => $selectedSyId, 'grade_level' => $level, 'view' => $activeView]) }}"
                       style="text-decoration: none; padding: 7px 13px; border-radius: 999px; font-size: 0.79rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s; {{ $isLevelActive ? 'background: #07095a; color: #ffffff; box-shadow: 0 3px 10px rgba(7,9,90,0.18);' : 'background: #f1f5f9; color: #334155;' }}">
                        <span>{{ $level }}</span>
                        <span style="padding: 1px 7px; border-radius: 999px; font-size: 0.7rem; background: {{ $isLevelActive ? 'rgba(255,222,27,0.22)' : '#e2e8f0' }}; color: {{ $isLevelActive ? '#ffde1b' : '#475569' }};">{{ $cnt }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Workspace View Switcher: Setup Matrix vs. Weekly Timetable --}}
            <div style="display: inline-flex; background: #f1f5f9; padding: 4px; border-radius: 10px; gap: 4px;">
                <a href="{{ route('admin.curriculum.index', ['school_year_id' => $selectedSyId, 'grade_level' => $selectedGrade, 'view' => 'matrix']) }}"
                   style="text-decoration: none; padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; {{ $activeView !== 'timetable' ? 'background: #ffffff; color: #07095a; box-shadow: 0 1px 4px rgba(0,0,0,0.08);' : 'color: #64748b;' }}">
                    <i data-lucide="table-2" style="width: 14px; height: 14px;"></i> 1. Setup Matrix
                </a>
                <a href="{{ route('admin.curriculum.index', ['school_year_id' => $selectedSyId, 'grade_level' => $selectedGrade, 'view' => 'timetable']) }}"
                   style="text-decoration: none; padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; {{ $activeView === 'timetable' ? 'background: #ffffff; color: #07095a; box-shadow: 0 1px 4px rgba(0,0,0,0.08);' : 'color: #64748b;' }}">
                    <i data-lucide="calendar-days" style="width: 14px; height: 14px;"></i> 2. Weekly Timetable
                </a>
            </div>
        </div>

        {{-- Filter & Search Row --}}
        <form action="{{ route('admin.curriculum.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <input type="hidden" name="grade_level" value="{{ $selectedGrade }}">
            <input type="hidden" name="view" value="{{ $activeView }}">

            <div class="admin-search-box" style="flex: 2; min-width: 210px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8; pointer-events: none;"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search subject title..." class="admin-search-input" data-auto-search="true">
            </div>

            <div style="min-width: 170px;">
                <select name="school_year_id" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ (int)$selectedSyId === (int)$sy->id ? 'selected' : '' }}>
                            SY {{ $sy->name }}{{ $sy->is_current ? ' (Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if($activeView !== 'timetable')
                <div style="min-width: 165px;">
                    <select name="status" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                        <option value="">All Setup Statuses</option>
                        <option value="scheduled" {{ $statusFilter === 'scheduled' ? 'selected' : '' }}>Fully Scheduled</option>
                        <option value="needs_schedule" {{ $statusFilter === 'needs_schedule' ? 'selected' : '' }}>Needs Schedule Slot</option>
                        <option value="unassigned" {{ $statusFilter === 'unassigned' ? 'selected' : '' }}>Unassigned Teacher</option>
                    </select>
                </div>
            @else
                <div style="min-width: 185px;">
                    <select name="teacher_id" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                        <option value="">All Faculty Members</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}" {{ (string)$selectedTeacherId === (string)$t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div style="display: flex; gap: 6px;">
                <button type="submit" class="btn btn-navy btn-sm" style="padding: 9px 16px; font-weight: 700;">
                    <i data-lucide="filter" style="width: 14px; height: 14px;"></i> Apply
                </button>
                @if($search !== '' || $statusFilter !== '' || $selectedTeacherId !== '')
                    <a href="{{ route('admin.curriculum.index', ['school_year_id' => $selectedSyId, 'grade_level' => $selectedGrade, 'view' => $activeView]) }}"
                       class="btn btn-outline btn-sm" style="padding: 9px 12px;" title="Reset Filters">
                        <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($activeView === 'timetable')
        {{-- ==========================================================
             VIEW 2: VISUAL WEEKLY TIMETABLE GRID (Mon – Sat)
             ========================================================== --}}
        <div class="card" style="margin: 0; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800;">
                        Weekly Class Timetable — {{ $selectedGrade ?: 'All Grade Levels' }} ({{ $selectedSy?->name }})
                    </h3>
                    <p style="margin: 2px 0 0; font-size: 0.8rem; color: #64748b;">
                        Click any schedule card to edit its time slot or room, or click <strong>+ Quick Setup</strong> to add a new class.
                    </p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline btn-sm" style="font-size: 0.76rem; font-weight: 700;">
                        <i data-lucide="list" style="width: 13px; height: 13px;"></i> Raw Schedule List
                    </a>
                </div>
            </div>

            @if($timetableSchedules->count() > 0)
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)); gap: 12px;">
                    @foreach($daysOfWeek as $day)
                        @php
                            $daySlots = $timetableSchedules->where('day_of_week', $day)->values();
                        @endphp
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 10px; min-height: 220px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; border-bottom: 2px solid #07095a;">
                                <span style="font-weight: 800; color: #07095a; font-size: 0.86rem;">{{ $day }}</span>
                                <span style="font-size: 0.72rem; font-weight: 700; background: #e2e8f0; color: #334155; padding: 2px 8px; border-radius: 999px;">
                                    {{ $daySlots->count() }} {{ $daySlots->count() === 1 ? 'class' : 'classes' }}
                                </span>
                            </div>

                            @forelse($daySlots as $slot)
                                @php
                                    $theme = $slot->color_theme;
                                    $subj = $slot->subjectAssignment?->subject;
                                    $tchr = $slot->subjectAssignment?->teacher;
                                @endphp
                                <div style="background: {{ $theme['bg'] }}; border-left: 4px solid {{ $theme['accent'] }}; border-top: 1px solid {{ $theme['border'] }}; border-right: 1px solid {{ $theme['border'] }}; border-bottom: 1px solid {{ $theme['border'] }}; border-radius: 8px; padding: 10px;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 4px;">
                                        <span style="font-size: 0.72rem; font-weight: 800; color: {{ $theme['accent'] }};">
                                            {{ $slot->formatted_time }}
                                        </span>
                                        <span style="font-size: 0.68rem; font-weight: 700; background: {{ $theme['badge_bg'] }}; color: {{ $theme['badge_text'] }}; padding: 1px 6px; border-radius: 4px;">
                                            {{ $slot->subjectAssignment?->grade_level }}
                                        </span>
                                    </div>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.85rem; margin-top: 4px;">
                                        {{ $subj?->name ?? '(Deleted Subject)' }}
                                    </div>
                                    <div style="font-size: 0.74rem; color: #475569; margin-top: 2px; display: flex; align-items: center; gap: 4px;">
                                        <i data-lucide="user" style="width: 11px; height: 11px;"></i>
                                        <span>{{ $tchr?->name ?? ($slot->subjectAssignment?->teacher_id ? '(Deleted Teacher)' : 'No Teacher (Arrival / Routine)') }}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(0,0,0,0.08);">
                                        <span style="font-size: 0.71rem; font-weight: 700; color: #334155;">
                                            <i data-lucide="map-pin" style="width: 11px; height: 11px; display: inline;"></i> {{ $slot->room ?: 'TBA' }}
                                        </span>
                                        <div style="display: flex; gap: 6px;">
                                            <a href="{{ route('admin.schedules.edit', $slot) }}" style="font-size: 0.72rem; font-weight: 700; color: #07095a; text-decoration: none;" title="Edit Slot">Edit</a>
                                            <form action="{{ route('admin.schedules.destroy', $slot) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Remove this schedule slot?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" style="background: none; border: none; padding: 0; font-size: 0.72rem; font-weight: 700; color: #dc2626; cursor: pointer;">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div style="flex: 1; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 0.78rem; font-style: italic; text-align: center; padding: 20px 6px;">
                                    No classes scheduled
                                </div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            @else
                <div style="text-align: center; padding: 44px 20px; color: #64748b;">
                    <i data-lucide="calendar-x" style="width: 42px; height: 42px; opacity: 0.45; margin-bottom: 8px;"></i>
                    <p style="margin: 0; font-weight: 700; font-size: 0.95rem; color: #07095a;">No class schedules configured for this filter yet.</p>
                    <p style="margin: 4px 0 14px; font-size: 0.82rem;">Switch to the Setup Matrix or use Quick Setup to assign a teacher and schedule time slots.</p>
                    <button type="button" onclick="openQuickSetupModal()" class="btn btn-gold btn-sm" style="font-weight: 800;">
                        <i data-lucide="zap" style="width: 14px; height: 14px;"></i> + Quick Setup Class
                    </button>
                </div>
            @endif
        </div>
    @else
        {{-- ==========================================================
             VIEW 1: UNIFIED 3-IN-1 SETUP MATRIX (Subject + Teacher + Schedule)
             ========================================================== --}}
        <div class="card" style="margin: 0; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800;">
                        Curriculum, Teaching Load &amp; Schedule Matrix — {{ $selectedGrade ?: 'All Grade Levels' }}
                    </h3>
                    <p style="margin: 2px 0 0; font-size: 0.8rem; color: #64748b;">
                        Step 1: Subject is listed below &rarr; Step 2: Pick a Teacher inline &rarr; Step 3: Click <strong>+ Add Slot</strong> to set days &amp; time.
                    </p>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" onclick="openQuickSetupModal()" class="btn btn-navy btn-sm" style="font-size: 0.78rem; font-weight: 700;">
                        <i data-lucide="plus" style="width: 14px; height: 14px; color: #ffde1b;"></i> Add Subject / Load / Schedule
                    </button>
                </div>
            </div>

            @if($unifiedRows->count() > 0)
                <div class="dashboard-table-wrap">
                    <table style="width: 100%; border-collapse: collapse; min-width: 860px; font-size: 0.86rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left;">
                                <th style="padding: 12px 14px; color: #07095a; font-weight: 800; width: 24%;">1. Subject &amp; Grade</th>
                                <th style="padding: 12px 14px; color: #07095a; font-weight: 800; width: 26%;">2. Assigned Teacher (Load)</th>
                                <th style="padding: 12px 14px; color: #07095a; font-weight: 800; width: 32%;">3. Weekly Class Schedule Slots</th>
                                <th style="padding: 12px 14px; color: #07095a; font-weight: 800; width: 10%;">Status</th>
                                <th style="padding: 12px 14px; color: #07095a; font-weight: 800; text-align: right; width: 8%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unifiedRows as $row)
                                @php
                                    $subj = $row->subject;
                                    $assn = $row->assignment;
                                    $tchr = $row->teacher;
                                    $slots = $row->schedules;
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9; vertical-align: middle;">
                                    {{-- Column 1: Subject --}}
                                    <td style="padding: 14px;">
                                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px; flex-wrap: wrap;">
                                            <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.72rem; font-weight: 700;">
                                                {{ $row->grade_level }}
                                            </span>
                                            @if(isset($subj->is_subject) && !$subj->is_subject)
                                                <span class="admin-badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.69rem; font-weight: 700;" title="Non-Academic Routine Period (Excluded from DepEd grading)">
                                                    <i data-lucide="clock" style="width: 10px; height: 10px; display: inline;"></i> Routine
                                                </span>
                                            @else
                                                <span class="admin-badge" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.69rem; font-weight: 700;" title="Academic Subject (Graded, SF9, Assignments)">
                                                    <i data-lucide="book-open" style="width: 10px; height: 10px; display: inline;"></i> Academic
                                                </span>
                                            @endif
                                        </div>
                                        <div style="font-weight: 800; color: #0f172a; font-size: 0.94rem;">
                                            {{ $subj->name }}
                                        </div>
                                        @if($subj->description)
                                            <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                                {{ Str::limit($subj->description, 55) }}
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Column 2: Inline Teacher Selector (Teaching Load) --}}
                                    <td style="padding: 14px;">
                                        <form action="{{ route('admin.curriculum.assign-teacher') }}" method="POST" style="margin: 0; display: flex; align-items: center; gap: 6px;">
                                            @csrf
                                            <input type="hidden" name="subject_id" value="{{ $subj->id }}">
                                            <input type="hidden" name="school_year_id" value="{{ $selectedSyId }}">
                                            <select name="teacher_id"
                                                    onchange="this.form.submit()"
                                                    style="width: 100%; max-width: 235px; padding: 7px 10px; border-radius: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer; border: 1px solid {{ $tchr ? '#cbd5e1' : ($assn && !$assn->teacher_id ? '#86efac' : '#fcd34d') }}; background: {{ $tchr ? '#ffffff' : ($assn && !$assn->teacher_id ? '#f0fdf4' : '#fefce8') }}; color: {{ $tchr ? '#07095a' : ($assn && !$assn->teacher_id ? '#15803d' : '#92400e') }};">
                                                <option value="">— No Teacher (Arrival / Routine) —</option>
                                                @foreach($teachers as $teacherOption)
                                                    <option value="{{ $teacherOption->id }}" {{ ($assn && (int)$assn->teacher_id === (int)$teacherOption->id) ? 'selected' : '' }}>
                                                        {{ $teacherOption->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                        @if($assn && $assn->teacher_id && !$tchr)
                                            <div style="font-size: 0.72rem; color: #dc2626; font-weight: 700; margin-top: 3px;">
                                                Previously assigned teacher was deleted. Pick a replacement above.
                                            </div>
                                        @elseif($assn && !$assn->teacher_id)
                                            <div style="font-size: 0.72rem; color: #15803d; font-weight: 700; margin-top: 3px;">
                                                Routine / Arrival / Break (No teacher required)
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Column 3: Weekly Schedule Slots --}}
                                    <td style="padding: 14px;">
                                        @if($slots->count() > 0)
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                @foreach($slots as $slot)
                                                    <div style="display: inline-flex; align-items: center; justify-content: space-between; gap: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 5px 10px; font-size: 0.78rem;">
                                                        <div>
                                                            <strong style="color: #07095a;">{{ substr($slot->day_of_week, 0, 3) }}</strong>
                                                            <span style="color: #334155; margin-left: 4px;">{{ $slot->formatted_time }}</span>
                                                            @if($slot->room)
                                                                <span style="color: #64748b; font-size: 0.73rem; margin-left: 4px;">• {{ $slot->room }}</span>
                                                            @endif
                                                        </div>
                                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                            <a href="{{ route('admin.schedules.edit', $slot) }}" style="color: #2563eb; text-decoration: none; font-size: 0.72rem; font-weight: 700;" title="Edit slot">Edit</a>
                                                            <form action="{{ route('admin.schedules.destroy', $slot) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Remove {{ $slot->day_of_week }} ({{ $slot->formatted_time }}) slot?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" style="background: none; border: none; color: #dc2626; font-size: 0.75rem; font-weight: 800; cursor: pointer; padding: 0;" title="Remove slot">&times;</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endforeach
                                                <div>
                                                    <button type="button"
                                                            onclick="openScheduleSlotModal({{ $subj->id }}, @js($subj->name), @js($row->grade_level), {{ $assn?->teacher_id ?? 'null' }})"
                                                            style="background: none; border: 1px dashed #94a3b8; color: #07095a; border-radius: 6px; padding: 4px 10px; font-size: 0.74rem; font-weight: 700; cursor: pointer;">
                                                        + Add Another Day/Time
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <button type="button"
                                                    onclick="openScheduleSlotModal({{ $subj->id }}, @js($subj->name), @js($row->grade_level), {{ $assn?->teacher_id ?? 'null' }})"
                                                    class="btn btn-sm"
                                                    style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; padding: 6px 12px; font-size: 0.76rem; font-weight: 800; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px;">
                                                <i data-lucide="calendar-plus" style="width: 13px; height: 13px;"></i> + Set Days &amp; Time
                                            </button>
                                        @endif
                                    </td>

                                    {{-- Column 4: Setup Status --}}
                                    <td style="padding: 14px;">
                                        @if($row->setup_status === 'scheduled')
                                            <span class="admin-badge" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.73rem;">
                                                Scheduled
                                            </span>
                                        @elseif($row->setup_status === 'needs_schedule')
                                            <span class="admin-badge" style="background: #fef9c3; color: #854d0e; border: 1px solid #fde047; font-size: 0.73rem;">
                                                Needs Time Slot
                                            </span>
                                        @else
                                            <span class="admin-badge" style="background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; font-size: 0.73rem;">
                                                No Teacher
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Column 5: Subject Actions --}}
                                    <td style="padding: 14px; text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            <a href="{{ route('admin.subjects.edit', $subj) }}" class="btn btn-gold btn-sm" style="padding: 5px 10px; font-size: 0.75rem; font-weight: 700;" title="Edit Subject Details">
                                                <i data-lucide="edit-3" style="width: 12px; height: 12px;"></i>
                                            </a>
                                            <form action="{{ route('admin.subjects.destroy', $subj) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Delete this subject from the catalog?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 5px 8px; font-size: 0.75rem; border-radius: 8px;" title="Delete Subject">
                                                    <i data-lucide="trash-2" style="width: 12px; height: 12px;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                    <i data-lucide="layers" style="width: 42px; height: 42px; opacity: 0.45; margin-bottom: 8px;"></i>
                    <p style="margin: 0; font-weight: 700; font-size: 0.96rem; color: #07095a;">No subjects found for this filter.</p>
                    <p style="margin: 4px 0 14px; font-size: 0.82rem;">Click the button below to create a subject, assign its teacher, and set its schedule in one step.</p>
                    <button type="button" onclick="openQuickSetupModal()" class="btn btn-gold btn-sm" style="font-weight: 800;">
                        <i data-lucide="zap" style="width: 14px; height: 14px;"></i> + Quick Setup (Subject + Teacher + Schedule)
                    </button>
                </div>
            @endif
        </div>
    @endif
</div>

{{-- =====================================================================
     MODAL 1: ALL-IN-ONE QUICK SETUP (Subject + Teaching Load + Schedule)
     ===================================================================== --}}
<div id="quickSetupModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.55); z-index: 1200; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: min(680px, 100%); max-height: 92vh; overflow-y: auto; border-radius: 16px; box-shadow: 0 24px 48px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px 16px 0 0;">
            <div>
                <span style="font-size: 0.7rem; font-weight: 800; color: #ffde1b; text-transform: uppercase; letter-spacing: 0.06em;">All-in-One Wizard</span>
                <h3 style="margin: 2px 0 0; font-size: 1.08rem; font-weight: 800; color: #ffffff;">Quick Setup: Subject + Teacher + Schedule</h3>
            </div>
            <button type="button" onclick="closeCurriculumModal('quickSetupModal')" style="background: rgba(255,255,255,0.15); border: none; color: #ffffff; width: 32px; height: 32px; border-radius: 8px; font-size: 1.1rem; cursor: pointer;">&times;</button>
        </div>

        <form action="{{ route('admin.curriculum.quick-setup') }}" method="POST" style="padding: 20px 22px; display: flex; flex-direction: column; gap: 18px;">
            @csrf
            <input type="hidden" name="school_year_id" value="{{ $selectedSyId }}">

            {{-- Step 1: Subject --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                    <span style="font-weight: 800; color: #07095a; font-size: 0.88rem;">Step 1: Subject Information</span>
                    <div style="display: inline-flex; gap: 10px; font-size: 0.78rem; font-weight: 700;">
                        <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                            <input type="radio" name="subject_mode" value="new" checked onchange="toggleQuickSubjectMode(this.value)"> Create New Subject
                        </label>
                        <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                            <input type="radio" name="subject_mode" value="existing" onchange="toggleQuickSubjectMode(this.value)"> Pick Existing Subject
                        </label>
                    </div>
                </div>

                {{-- New Subject Fields --}}
                <div id="quickNewSubjectFields" class="form-grid" style="gap: 12px;">
                    <div class="full-width">
                        <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Subject Title * <span style="font-weight: 600; color: #64748b;">(e.g. Mathematics, Bible Study, Arrival Time)</span></label>
                        <input type="text" name="name" id="quickSubjectNameInput" placeholder="e.g. Bible Study" class="admin-search-input" style="padding-left: 12px; width: 100%;" oninput="handleQuickSubjectNameInput(this)">
                        <div id="quickExistingSubjectHint" style="display: none; margin-top: 6px; padding: 7px 12px; background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 8px; font-size: 0.76rem; color: #1e40af; font-weight: 700;">
                            <i data-lucide="info" style="width: 13px; height: 13px; vertical-align: -2px; margin-right: 4px;"></i>
                            <span id="quickExistingSubjectHintText"></span>
                        </div>
                    </div>

                    {{-- Subject Classification: Academic vs Non-Academic Routine --}}
                    <div class="full-width">
                        <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 6px;">
                            Subject Classification <span style="color: #cf0707;">*</span>
                            <span style="font-weight: 600; color: #64748b; font-size: 0.72rem;">(Choose Academic or Non-Academic Routine)</span>
                        </label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 10px;">
                            <label id="quickClassAcademicCard" style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1.5px solid #16a34a; border-radius: 10px; cursor: pointer; background: #f0fdf4; transition: all 0.15s ease;">
                                <input type="radio" name="is_subject" id="quickIsSubjectAcademic" value="1" checked style="margin-top: 3px;" onchange="updateQuickClassificationUI(1, true)">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                        <span style="font-weight: 800; color: #07095a; font-size: 0.84rem;">Academic Subject</span>
                                        <span class="admin-badge" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 0.67rem; padding: 1px 6px; font-weight: 800;">Graded / SF9</span>
                                    </div>
                                    <span style="font-size: 0.72rem; color: #475569; line-height: 1.35; display: block; margin-top: 2px;">
                                        Included in quarterly grading sheets, DepEd Form 137/SF9 report cards, and student assignments.
                                    </span>
                                </div>
                            </label>

                            <label id="quickClassRoutineCard" style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; cursor: pointer; background: #ffffff; transition: all 0.15s ease;">
                                <input type="radio" name="is_subject" id="quickIsSubjectRoutine" value="0" style="margin-top: 3px;" onchange="updateQuickClassificationUI(0, true)">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                        <span style="font-weight: 800; color: #b45309; font-size: 0.84rem;">Non-Academic Routine</span>
                                        <span class="admin-badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.67rem; padding: 1px 6px; font-weight: 800;">Schedule Only</span>
                                    </div>
                                    <span style="font-size: 0.72rem; color: #64748b; line-height: 1.35; display: block; margin-top: 2px;">
                                        Arrival Time, Recess, Lunch, Break, Assembly, or Dismissal (Timetable slot only, excluded from grading).
                                    </span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="full-width">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 6px;">
                            <label style="font-size: 0.76rem; font-weight: 700; color: #334155;">
                                Select Grade Level(s) * <span style="font-weight: 600; color: #64748b;">(Check multiple grades for Combined / Multi-Grade classes like Bible Study)</span>
                            </label>
                            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                <button type="button" onclick="selectQuickGrades(['Kindergarten','Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6'])" style="font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #07095a; cursor: pointer;">All Grades</button>
                                <button type="button" onclick="selectQuickGrades(['Grade 1','Grade 2','Grade 3'])" style="font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #07095a; cursor: pointer;">G1–G3</button>
                                <button type="button" onclick="selectQuickGrades(['Grade 4','Grade 5','Grade 6'])" style="font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #07095a; cursor: pointer;">G4–G6</button>
                                <button type="button" onclick="selectQuickGrades([])" style="font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #64748b; cursor: pointer;">Clear</button>
                            </div>
                        </div>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            @foreach($gradeLevels as $idx => $g)
                                @php
                                    $isChecked = ($selectedGrade === $g) || ($selectedGrade === '' && $idx === 0);
                                @endphp
                                <label style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #cbd5e1; padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; color: #07095a; cursor: pointer;">
                                    <input type="checkbox" name="grade_levels[]" value="{{ $g }}" class="quick-grade-checkbox" {{ $isChecked ? 'checked' : '' }} onchange="checkExistingSubjectMatch()">
                                    <span>{{ $g }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="full-width">
                        <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Description (Optional)</label>
                        <input type="text" name="description" placeholder="Brief subject description..." class="admin-search-input" style="padding-left: 12px; width: 100%;">
                    </div>
                </div>

                {{-- Existing Subject Selector --}}
                <div id="quickExistingSubjectFields" style="display: none;">
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Select Existing Subject *</label>
                    <select name="subject_id" class="admin-select-pill" style="width: 100%;">
                        <option value="">— Choose Subject —</option>
                        @foreach($allSubjectsCatalog as $catSubj)
                            <option value="{{ $catSubj->id }}">
                                {{ $catSubj->name }} ({{ $catSubj->grade_level }}) — {{ (isset($catSubj->is_subject) && !$catSubj->is_subject) ? 'Non-Academic Routine' : 'Academic' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Step 2: Teaching Load (Teacher) --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="font-weight: 800; color: #07095a; font-size: 0.88rem; margin-bottom: 8px;">
                    Step 2: Assign Faculty Teaching Load <span style="font-weight: 600; color: #64748b; font-size: 0.76rem;">(Optional — leave blank for Arrival Time / Break / Recess)</span>
                </div>
                <select name="teacher_id" class="admin-select-pill" style="width: 100%;">
                    <option value="">— No Teacher (Arrival Time / Break / Assign Later) —</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Step 3: Weekly Schedule Slots --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="font-weight: 800; color: #07095a; font-size: 0.88rem; margin-bottom: 4px;">
                    Step 3: Weekly Class Schedule <span style="font-weight: 600; color: #64748b; font-size: 0.76rem;">(Optional — sets days, time &amp; room right away)</span>
                </div>
                <p style="margin: 0 0 10px; font-size: 0.75rem; color: #64748b;">
                    Check the days this class meets. The system automatically checks room and teacher conflicts.
                </p>

                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px;">
                    @foreach($daysOfWeek as $day)
                        <label style="display: inline-flex; align-items: center; gap: 5px; background: #ffffff; border: 1px solid #cbd5e1; padding: 6px 11px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; color: #07095a; cursor: pointer;">
                            <input type="checkbox" name="days_of_week[]" value="{{ $day }}"> {{ substr($day, 0, 3) }}
                        </label>
                    @endforeach
                </div>

                <div class="grid-responsive-3" style="gap: 10px;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Start Time</label>
                        <input type="time" name="start_time" class="admin-search-input" style="padding-left: 10px; width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px;">End Time</label>
                        <input type="time" name="end_time" class="admin-search-input" style="padding-left: 10px; width: 100%;">
                    </div>
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label style="font-size: 0.75rem; font-weight: 700; color: #334155;">Room / Venue</label>
                            <a href="{{ route('admin.rooms.index') }}" style="font-size: 0.68rem; font-weight: 700; color: #1d4ed8; text-decoration: none;">Manage Rooms</a>
                        </div>
                        <select name="room" class="admin-select-pill" style="width: 100%;">
                            <option value="">— Select Room / Venue —</option>
                            @php
                                $exclusiveRooms = isset($classrooms) ? $classrooms->where('is_shared', false) : collect();
                                $sharedRooms = isset($classrooms) ? $classrooms->where('is_shared', true) : collect();
                            @endphp
                            @if($sharedRooms->isNotEmpty())
                                <optgroup label="For Everyone / Shared Venues (No Conflict)">
                                    @foreach($sharedRooms as $rm)
                                        <option value="{{ $rm->room_number }}">{{ $rm->room_number }} (Shared — For Everyone)</option>
                                    @endforeach
                                </optgroup>
                            @else
                                <optgroup label="For Everyone / Shared Venues (No Conflict)">
                                    <option value="Canteen">Canteen (Shared — For Everyone)</option>
                                    <option value="Ground Floor">Ground Floor (Shared — For Everyone)</option>
                                </optgroup>
                            @endif
                            @if($exclusiveRooms->isNotEmpty())
                                <optgroup label="Exclusive Classrooms (1 Class Only)">
                                    @foreach($exclusiveRooms as $rm)
                                        <option value="{{ $rm->room_number }}">{{ $rm->room_number }}{{ $rm->grade_level ? ' (' . $rm->grade_level . ')' : '' }}</option>
                                    @endforeach
                                </optgroup>
                            @else
                                <optgroup label="Exclusive Classrooms (1 Class Only)">
                                    <option value="Room 101">Room 101</option>
                                    <option value="Room 102">Room 102</option>
                                    <option value="Room 103">Room 103</option>
                                    <option value="Room 201">Room 201</option>
                                    <option value="Room 202">Room 202</option>
                                    <option value="Room 203">Room 203</option>
                                    <option value="Room 204">Room 204</option>
                                </optgroup>
                            @endif
                        </select>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 4px;">
                <button type="button" onclick="closeCurriculumModal('quickSetupModal')" class="btn btn-outline btn-sm" style="padding: 9px 16px; font-weight: 700;">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 9px 20px; font-weight: 800;">
                    <i data-lucide="check" style="width: 15px; height: 15px;"></i> Save Complete Setup
                </button>
            </div>
        </form>
    </div>
</div>

{{-- =====================================================================
     MODAL 2: INLINE ADD SCHEDULE SLOT FOR SPECIFIC SUBJECT ROW
     ===================================================================== --}}
<div id="scheduleSlotModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.55); z-index: 1200; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: min(540px, 100%); border-radius: 16px; box-shadow: 0 24px 48px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px 16px 0 0;">
            <div>
                <span id="slotModalGradeBadge" style="font-size: 0.7rem; font-weight: 800; color: #ffde1b; text-transform: uppercase;">Grade Level</span>
                <h3 id="slotModalTitle" style="margin: 2px 0 0; font-size: 1rem; font-weight: 800; color: #ffffff;">Set Class Schedule</h3>
            </div>
            <button type="button" onclick="closeCurriculumModal('scheduleSlotModal')" style="background: rgba(255,255,255,0.15); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 8px; font-size: 1.1rem; cursor: pointer;">&times;</button>
        </div>

        <form action="{{ route('admin.curriculum.store-schedule') }}" method="POST" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;">
            @csrf
            <input type="hidden" name="subject_id" id="slotModalSubjectId">
            <input type="hidden" name="school_year_id" value="{{ $selectedSyId }}">

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Assigned Teacher <span style="font-weight: 600; color: #64748b;">(Optional for Arrival Time / Break)</span></label>
                <select name="teacher_id" id="slotModalTeacherId" class="admin-select-pill" style="width: 100%;">
                    <option value="">— No Teacher (Arrival Time / Break / Activity) —</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 6px;">Select Days of the Week *</label>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    @foreach($daysOfWeek as $day)
                        <label style="display: inline-flex; align-items: center; gap: 5px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 10px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; color: #07095a; cursor: pointer;">
                            <input type="checkbox" name="days_of_week[]" value="{{ $day }}" class="slot-day-checkbox"> {{ substr($day, 0, 3) }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid-responsive-3" style="gap: 10px;">
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Start Time *</label>
                    <input type="time" name="start_time" value="08:00" required class="admin-search-input" style="padding-left: 10px; width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px;">End Time *</label>
                    <input type="time" name="end_time" value="09:00" required class="admin-search-input" style="padding-left: 10px; width: 100%;">
                </div>
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                        <label style="font-size: 0.75rem; font-weight: 700; color: #334155;">Room / Venue</label>
                        <a href="{{ route('admin.rooms.index') }}" style="font-size: 0.68rem; font-weight: 700; color: #1d4ed8; text-decoration: none;">Manage Rooms</a>
                    </div>
                    <select name="room" class="admin-select-pill" style="width: 100%;">
                        <option value="">— Select Room / Venue —</option>
                        @if($sharedRooms->isNotEmpty())
                            <optgroup label="For Everyone / Shared Venues (No Conflict)">
                                @foreach($sharedRooms as $rm)
                                    <option value="{{ $rm->room_number }}">{{ $rm->room_number }} (Shared — For Everyone)</option>
                                @endforeach
                            </optgroup>
                        @else
                            <optgroup label="For Everyone / Shared Venues (No Conflict)">
                                <option value="Canteen">Canteen (Shared — For Everyone)</option>
                                <option value="Ground Floor">Ground Floor (Shared — For Everyone)</option>
                            </optgroup>
                        @endif
                        @if($exclusiveRooms->isNotEmpty())
                            <optgroup label="Exclusive Classrooms (1 Class Only)">
                                @foreach($exclusiveRooms as $rm)
                                    <option value="{{ $rm->room_number }}">{{ $rm->room_number }}{{ $rm->grade_level ? ' (' . $rm->grade_level . ')' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @else
                            <optgroup label="Exclusive Classrooms (1 Class Only)">
                                <option value="Room 101">Room 101</option>
                                <option value="Room 102">Room 102</option>
                                <option value="Room 103">Room 103</option>
                                <option value="Room 201">Room 201</option>
                                <option value="Room 202">Room 202</option>
                                <option value="Room 203">Room 203</option>
                                <option value="Room 204">Room 204</option>
                            </optgroup>
                        @endif
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 6px;">
                <button type="button" onclick="closeCurriculumModal('scheduleSlotModal')" class="btn btn-outline btn-sm" style="padding: 8px 14px; font-weight: 700;">Cancel</button>
                <button type="submit" class="btn btn-navy btn-sm" style="padding: 8px 18px; font-weight: 800;">
                    <i data-lucide="calendar-plus" style="width: 14px; height: 14px; color: #ffde1b;"></i> Save Schedule Slot(s)
                </button>
            </div>
        </form>
    </div>
</div>

{{-- =====================================================================
     MODAL 3: CLONE TEACHING LOADS & SCHEDULES FROM ANOTHER SCHOOL YEAR
     ===================================================================== --}}
@if($schoolYears->count() > 1)
<div id="copyYearModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.55); z-index: 1200; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: min(500px, 100%); border-radius: 16px; box-shadow: 0 24px 48px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px 16px 0 0;">
            <div>
                <span style="font-size: 0.7rem; font-weight: 800; color: #ffde1b; text-transform: uppercase;">Fast Roll-Over</span>
                <h3 style="margin: 2px 0 0; font-size: 1rem; font-weight: 800; color: #ffffff;">Clone Teaching Loads &amp; Schedules</h3>
            </div>
            <button type="button" onclick="closeCurriculumModal('copyYearModal')" style="background: rgba(255,255,255,0.15); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 8px; font-size: 1.1rem; cursor: pointer;">&times;</button>
        </div>

        <form action="{{ route('admin.curriculum.copy-year') }}" method="POST" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;">
            @csrf
            <input type="hidden" name="grade_level" value="{{ $selectedGrade }}">

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Copy From (Source School Year) *</label>
                <select name="source_school_year_id" required class="admin-select-pill" style="width: 100%;">
                    @foreach($schoolYears as $sy)
                        @if((int)$sy->id !== (int)$selectedSyId)
                            <option value="{{ $sy->id }}">SY {{ $sy->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Copy Into (Target School Year) *</label>
                <select name="target_school_year_id" required class="admin-select-pill" style="width: 100%;">
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ (int)$sy->id === (int)$selectedSyId ? 'selected' : '' }}>
                            SY {{ $sy->name }}{{ $sy->is_current ? ' (Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a; cursor: pointer;">
                <input type="checkbox" name="include_schedules" value="1" checked>
                Also copy weekly class schedule time slots &amp; rooms
            </label>

            <p style="margin: 0; font-size: 0.75rem; color: #64748b;">
                Existing teaching loads in the target school year will be preserved and never overwritten.
            </p>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 6px;">
                <button type="button" onclick="closeCurriculumModal('copyYearModal')" class="btn btn-outline btn-sm" style="padding: 8px 14px; font-weight: 700;">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 8px 18px; font-weight: 800;">
                    <i data-lucide="copy" style="width: 14px; height: 14px;"></i> Clone Setup Now
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openCurriculumModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'flex';
    }

    function closeCurriculumModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }

    var quickUserManualClassification = false;

    function updateQuickClassificationUI(isAcademic, isManualClick) {
        if (isManualClick) {
            quickUserManualClassification = true;
        }
        var academicCard = document.getElementById('quickClassAcademicCard');
        var routineCard = document.getElementById('quickClassRoutineCard');
        var academicRadio = document.getElementById('quickIsSubjectAcademic');
        var routineRadio = document.getElementById('quickIsSubjectRoutine');

        if (Number(isAcademic) === 1) {
            if (academicRadio) academicRadio.checked = true;
            if (academicCard) {
                academicCard.style.borderColor = '#16a34a';
                academicCard.style.background = '#f0fdf4';
            }
            if (routineCard) {
                routineCard.style.borderColor = '#cbd5e1';
                routineCard.style.background = '#ffffff';
            }
        } else {
            if (routineRadio) routineRadio.checked = true;
            if (academicCard) {
                academicCard.style.borderColor = '#cbd5e1';
                academicCard.style.background = '#ffffff';
            }
            if (routineCard) {
                routineCard.style.borderColor = '#f59e0b';
                routineCard.style.background = '#fffbeb';
            }
        }
    }

@php
    $catalogJson = $allSubjectsCatalog->map(function ($s) {
        return [
            'name'         => strtolower(trim($s->name)),
            'grade_level'  => $s->grade_level === 'Kinder' ? 'Kindergarten' : $s->grade_level,
            'display_name' => $s->name,
        ];
    })->values();
@endphp

    var existingSubjectsCatalog = @json($catalogJson);

    function checkExistingSubjectMatch() {
        var nameInput = document.getElementById('quickSubjectNameInput');
        var hint = document.getElementById('quickExistingSubjectHint');
        var hintText = document.getElementById('quickExistingSubjectHintText');
        if (!nameInput || !hint || !hintText) return;

        var val = (nameInput.value || '').trim().toLowerCase();
        if (!val) {
            hint.style.display = 'none';
            return;
        }

        var selectedGrades = [];
        document.querySelectorAll('.quick-grade-checkbox:checked').forEach(function(cb) {
            selectedGrades.push(cb.value === 'Kinder' ? 'Kindergarten' : cb.value);
        });

        var matched = existingSubjectsCatalog.filter(function(s) {
            return s.name === val && (selectedGrades.length === 0 || selectedGrades.indexOf(s.grade_level) !== -1);
        });

        if (matched.length > 0) {
            var gradesList = Array.from(new Set(matched.map(function(m) { return m.grade_level; }))).join(', ');
            hintText.textContent = "Existing subject '" + matched[0].display_name + "' found in " + gradesList + ". Schedule slots will be attached directly to this existing subject without duplicate entries.";
            hint.style.display = 'block';
            if (window.lucide) {
                window.lucide.createIcons();
            }
        } else {
            hint.style.display = 'none';
        }
    }

@php
    $catalogJson = $allSubjectsCatalog->map(function ($s) {
        return [
            'name'         => strtolower(trim($s->name)),
            'grade_level'  => $s->grade_level === 'Kinder' ? 'Kindergarten' : $s->grade_level,
            'display_name' => $s->name,
        ];
    })->values();
@endphp

    var existingSubjectsCatalog = @json($catalogJson);

    function checkExistingSubjectMatch() {
        var nameInput = document.getElementById('quickSubjectNameInput');
        var hint = document.getElementById('quickExistingSubjectHint');
        var hintText = document.getElementById('quickExistingSubjectHintText');
        if (!nameInput || !hint || !hintText) return;

        var val = (nameInput.value || '').trim().toLowerCase();
        if (!val) {
            hint.style.display = 'none';
            return;
        }

        var selectedGrades = [];
        document.querySelectorAll('.quick-grade-checkbox:checked').forEach(function(cb) {
            selectedGrades.push(cb.value === 'Kinder' ? 'Kindergarten' : cb.value);
        });

        var matched = existingSubjectsCatalog.filter(function(s) {
            return s.name === val && (selectedGrades.length === 0 || selectedGrades.indexOf(s.grade_level) !== -1);
        });

        if (matched.length > 0) {
            var gradesList = Array.from(new Set(matched.map(function(m) { return m.grade_level; }))).join(', ');
            hintText.textContent = "Existing subject '" + matched[0].display_name + "' found in " + gradesList + ". Schedule slots will be attached directly to this existing subject without duplicate entries.";
            hint.style.display = 'block';
            if (window.lucide) {
                window.lucide.createIcons();
            }
        } else {
            hint.style.display = 'none';
        }
    }

    function handleQuickSubjectNameInput(input) {
        checkExistingSubjectMatch();
        if (quickUserManualClassification) return;
        var val = (input.value || '').trim().toLowerCase();
        var routineKeywords = ['arrival', 'recess', 'lunch', 'break', 'assembly', 'flag ceremony', 'dismissal', 'homeroom routine', 'routine', 'dispersal', 'cleanup', 'clean-up', 'quiet time'];
        var isRoutine = false;
        for (var i = 0; i < routineKeywords.length; i++) {
            if (val.indexOf(routineKeywords[i]) !== -1) {
                isRoutine = true;
                break;
            }
        }
        updateQuickClassificationUI(isRoutine ? 0 : 1, false);
    }

    function openQuickSetupModal() {
        quickUserManualClassification = false;
        var nameInput = document.getElementById('quickSubjectNameInput');
        if (nameInput && nameInput.value.trim() !== '') {
            handleQuickSubjectNameInput(nameInput);
        } else {
            updateQuickClassificationUI(1, false);
            var hint = document.getElementById('quickExistingSubjectHint');
            if (hint) hint.style.display = 'none';
        }
        openCurriculumModal('quickSetupModal');
    }

    function selectQuickGrades(grades) {
        var boxes = document.querySelectorAll('.quick-grade-checkbox');
        boxes.forEach(function(cb) {
            cb.checked = grades.indexOf(cb.value) !== -1;
        });
        checkExistingSubjectMatch();
    }

    function toggleQuickSubjectMode(mode) {
        var newFields = document.getElementById('quickNewSubjectFields');
        var existingFields = document.getElementById('quickExistingSubjectFields');
        if (mode === 'existing') {
            newFields.style.display = 'none';
            existingFields.style.display = 'block';
        } else {
            newFields.style.display = 'grid';
            existingFields.style.display = 'none';
        }
    }

    function openScheduleSlotModal(subjectId, subjectLabel, gradeLevel, teacherId) {
        document.getElementById('slotModalSubjectId').value = subjectId;
        document.getElementById('slotModalTitle').textContent = subjectLabel;
        document.getElementById('slotModalGradeBadge').textContent = gradeLevel;

        var teacherSelect = document.getElementById('slotModalTeacherId');
        if (teacherSelect) {
            teacherSelect.value = teacherId ? String(teacherId) : '';
        }

        var checkboxes = document.querySelectorAll('.slot-day-checkbox');
        checkboxes.forEach(function(cb) {
            cb.checked = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'].indexOf(cb.value) !== -1;
        });

        openCurriculumModal('scheduleSlotModal');
    }
</script>
@endsection

