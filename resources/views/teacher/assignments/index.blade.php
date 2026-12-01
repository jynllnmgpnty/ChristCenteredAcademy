@extends('layouts.dashboard')

@section('title', $selectedClass ? $selectedClass->subject->name . ' - Classroom' : 'My Classrooms')
@section('page_title', $selectedClass ? $selectedClass->subject->name : 'Teacher Classroom')

@section('content')
<style>
    /* ======================================================== */
    /* STANDARDIZED BRAND PALETTE & CLASSROOM AESTHETICS        */
    /* ======================================================== */
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #07095a;
        font-weight: 700;
        font-size: 0.86rem;
        text-decoration: none;
        padding: 8px 16px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 20px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(7, 9, 90, 0.04);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        transform: translateX(-3px);
    }

    .classroom-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
        gap: 24px;
        margin-top: 16px;
    }

    .classroom-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 16px -2px rgba(7, 9, 90, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        position: relative;
    }

    .classroom-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 18px 32px -6px rgba(7, 9, 90, 0.12);
        border-color: #cbd5e1;
    }

    .classroom-card-banner {
        padding: 22px 22px 20px;
        color: white;
        position: relative;
        min-height: 140px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background-size: cover;
        background-position: center;
    }

    .classroom-card-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(255, 255, 255, 0.18) 1.5px, transparent 1.5px);
        background-size: 16px 16px;
        opacity: 0.6;
        pointer-events: none;
    }

    .classroom-tags-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
        position: relative;
        z-index: 2;
    }

    .classroom-grade-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
    }

    .classroom-code-tag {
        font-size: 0.72rem;
        font-weight: 800;
        background: rgba(0, 0, 0, 0.25);
        backdrop-filter: blur(6px);
        color: rgba(255, 255, 255, 0.95);
        padding: 3px 10px;
        border-radius: 12px;
        letter-spacing: 0.04em;
    }

    .classroom-card-title {
        font-family: var(--font-heading);
        font-size: 1.25rem;
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 2px 0;
        line-height: 1.3;
        letter-spacing: -0.01em;
        text-decoration: none;
        display: block;
        text-shadow: 0 1px 3px rgba(0,0,0,0.2);
        position: relative;
        z-index: 2;
    }

    .classroom-card-title:hover {
        text-decoration: underline;
    }

    .classroom-card-subtitle {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.92);
        font-weight: 600;
        position: relative;
        z-index: 2;
    }

    .teacher-badge-float {
        position: absolute;
        right: 20px;
        bottom: -26px;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        border: 3.5px solid #ffffff;
        background: linear-gradient(135deg, #07095a, #143a91);
        color: #ffffff;
        box-shadow: 0 8px 18px rgba(7, 9, 90, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1rem;
        overflow: visible;
        z-index: 3;
    }

    .teacher-badge-float img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .verified-dot {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #ffde1b;
        color: #07095a;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 900;
    }

    .classroom-card-body {
        padding: 30px 20px 18px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #ffffff;
    }

    .classroom-stats-row {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 16px;
    }

    .classroom-stat-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        color: #334155;
        font-weight: 600;
    }

    .classroom-stat-item i {
        color: #07095a;
        width: 17px;
        height: 17px;
    }

    .classroom-card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }

    /* Inside Classroom View */
    .classroom-hero {
        border-radius: 18px;
        padding: 28px 28px;
        color: white;
        margin-bottom: 22px;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.12);
        position: relative;
        overflow: hidden;
    }

    .classroom-hero-title {
        font-family: var(--font-heading);
        font-size: 1.85rem;
        font-weight: 800;
        color: white;
        margin: 0 0 6px 0;
        letter-spacing: -0.01em;
    }

    .classroom-hero-meta {
        font-size: 0.88rem;
        color: rgba(255, 255, 255, 0.92);
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        margin-top: 10px;
    }

    /* Tabs */
    .gc-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 20px;
    }

    .gc-tab {
        padding: 12px 22px;
        font-family: var(--font-heading);
        font-size: 0.88rem;
        font-weight: 800;
        color: #64748b;
        text-decoration: none;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.15s ease;
    }

    .gc-tab:hover {
        color: #07095a;
        background: rgba(7, 9, 90, 0.02);
    }

    .gc-tab.active {
        color: #07095a;
        border-bottom-color: #07095a;
    }

    /* Live Search & Filter Bar for Assignments */
    .assignment-filter-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.03);
    }

    .search-input-wrap {
        position: relative;
        flex: 1;
        min-width: 240px;
        max-width: 380px;
    }

    .search-input-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        width: 16px;
        height: 16px;
    }

    .search-input-wrap input {
        width: 100%;
        padding: 9px 14px 9px 38px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.84rem;
        font-family: inherit;
        outline: none;
        background: #f8fafc;
        color: #0f172a;
        transition: all 0.2s ease;
    }

    .search-input-wrap input:focus {
        border-color: #07095a;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    /* Classwork Post Item */
    .classwork-item {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .classwork-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.08);
        transform: translateY(-2px);
    }

    .classwork-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .classwork-icon-assignment { background: rgba(7, 9, 90, 0.08); color: #07095a; }
    .classwork-icon-activity   { background: #fffbeb; color: #b45309; }
    .classwork-icon-announcement { background: #fff1f2; color: #cf0707; }

    .classwork-title {
        font-family: var(--font-heading);
        font-size: 1.02rem;
        font-weight: 800;
        color: #07095a;
        margin: 0 0 4px 0;
    }

    .classwork-meta {
        font-size: 0.78rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .status-badge-pill {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 5px 12px;
        border-radius: 16px;
        letter-spacing: 0.02em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .pill-done    { background: rgba(7, 9, 90, 0.07); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.18); }
    .pill-missing { background: #fff1f2; color: #cf0707; border: 1px solid #fecdd3; }

    /* Dropdown menu for + Create */
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        top: 100%;
        margin-top: 6px;
        background-color: white;
        min-width: 230px;
        box-shadow: 0 12px 28px rgba(7, 9, 90, 0.14);
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        z-index: 50;
        overflow: hidden;
    }

    .dropdown-content.show {
        display: block;
    }

    .dropdown-item {
        color: #0f172a;
        padding: 12px 18px;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.84rem;
        font-weight: 700;
        transition: background-color 0.15s;
    }

    .dropdown-item:hover {
        background-color: #f8fafc;
        color: #07095a;
    }

    /* Filter pills */
    .filter-pills {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-pill {
        padding: 7px 16px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 800;
        text-decoration: none;
        color: #64748b;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        transition: all 0.15s ease;
    }

    .filter-pill:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #07095a;
    }

    .filter-pill.active {
        background: #07095a;
        color: white;
        border-color: #07095a;
    }

    /* People Table */
    .people-section {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
    }

    .people-section-title {
        font-family: var(--font-heading);
        font-size: 1.15rem;
        font-weight: 800;
        color: #07095a;
        padding-bottom: 12px;
        border-bottom: 2px solid rgba(7, 9, 90, 0.08);
        margin: 0 0 16px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .people-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s;
    }

    .people-item:last-child {
        border-bottom: none;
    }

    .people-item:hover {
        background: #f8fafc;
        border-radius: 10px;
    }

    .people-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #eff6ff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        color: #07095a;
        font-size: 0.88rem;
        overflow: hidden;
        border: 1.5px solid #e2e8f0;
        flex-shrink: 0;
    }

    .people-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Grade Filter Dropdown in Dashboard Toolbar */
    .classroom-grade-filter-form {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 4px 12px 4px 14px;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.04);
        transition: all 0.2s ease;
    }
    .classroom-grade-filter-form:focus-within,
    .classroom-grade-filter-form:hover {
        border-color: #07095a;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.08);
    }
    .classroom-grade-filter-label {
        font-size: 0.76rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        margin: 0;
    }
    .classroom-grade-filter-select {
        border: none;
        background: transparent;
        font-family: inherit;
        font-size: 0.84rem;
        font-weight: 800;
        color: #07095a;
        padding: 6px 4px;
        cursor: pointer;
        outline: none;
    }
</style>

@if(!$selectedClass)
    {{-- ======================================================== --}}
    {{-- MAIN CLASSROOM VIEW: ALL ASSIGNED CLASSES (CARDS GRID)   --}}
    {{-- ======================================================== --}}
    
    <a href="{{ route('teacher.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Dashboard
    </a>

    <div class="dashboard-toolbar" style="margin-bottom: 22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <h2 style="margin:0; font-family:var(--font-heading); color:#07095a; font-size:1.6rem; font-weight:800; letter-spacing:-0.01em;">
                My Teaching Classrooms
            </h2>
            <p style="margin:4px 0 0; color:#64748b; font-size:0.86rem;">
                Official assigned loads for <strong>{{ Auth::user()->name }}</strong>. Select any classroom to manage classwork, post assignments, and record student task completion.
            </p>
        </div>
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <form method="GET" action="{{ route('teacher.assignments.index') }}" id="classroomFilterForm" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:0;">
                <div class="classroom-grade-filter-form">
                    <label for="classroomGradeFilter" class="classroom-grade-filter-label">
                        <i data-lucide="graduation-cap" style="width:15px;height:15px;color:#07095a;"></i>
                        <span>Grade:</span>
                    </label>
                    <select name="grade_level" id="classroomGradeFilter" class="classroom-grade-filter-select" onchange="this.form.submit()">
                        <option value="">All Grades ({{ ($assignedGrades ?? collect())->count() }})</option>
                        @foreach($assignedGrades ?? [] as $grade)
                            <option value="{{ $grade }}" {{ ($selectedGrade ?? '') === $grade ? 'selected' : '' }}>
                                {{ $grade }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="classroom-grade-filter-form">
                    <label for="classroomSubjectFilter" class="classroom-grade-filter-label">
                        <i data-lucide="book-open" style="width:15px;height:15px;color:#07095a;"></i>
                        <span>Subject:</span>
                    </label>
                    <select name="subject" id="classroomSubjectFilter" class="classroom-grade-filter-select" onchange="this.form.submit()">
                        <option value="">All Subjects ({{ ($assignedSubjects ?? collect())->count() }})</option>
                        @foreach($assignedSubjects ?? [] as $subjectName)
                            <option value="{{ $subjectName }}" {{ ($selectedSubject ?? '') === $subjectName ? 'selected' : '' }}>
                                {{ $subjectName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <a href="{{ route('teacher.assignments.create') }}" class="btn btn-navy" style="background:linear-gradient(135deg, #07095a, #143a91); color:white; font-weight:800; font-size:0.84rem; padding:11px 22px; border-radius:10px; display:inline-flex; align-items:center; gap:8px; text-decoration:none; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                <i data-lucide="plus" style="width:16px;height:16px;"></i> Create Classwork
            </a>
        </div>
    </div>

    @if($classLoads->isEmpty())
        <div style="background:white; border:1px solid #e2e8f0; border-radius:18px; padding:48px 24px; text-align:center; box-shadow:0 4px 16px rgba(7, 9, 90, 0.03);">
            <div style="width:68px; height:68px; border-radius:50%; background:rgba(7, 9, 90, 0.06); color:#07095a; display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">
                <i data-lucide="book-open" style="width:30px;height:30px;"></i>
            </div>
            <h3 style="margin:0 0 6px 0; font-family:var(--font-heading); color:#07095a; font-weight:800;">No Assigned Classes Found</h3>
            <p style="color:#64748b; max-width:440px; margin:0 auto; font-size:0.86rem;">You do not have any active teaching loads assigned for the current academic year yet. Please consult your academic registrar.</p>
        </div>
    @else
        <div class="classroom-grid">
            @foreach($classLoads as $load)
                <div class="classroom-card">
                    {{-- Header Banner with Gradient & Floating Badge --}}
                    <div class="classroom-card-banner" style="background: {{ $load->banner_gradient ?? 'linear-gradient(135deg, #07095a, #143a91)' }};">
                        <div class="classroom-tags-row">
                            <span class="classroom-grade-tag">
                                <i data-lucide="book" style="width:11px;height:11px;"></i> {{ $load->grade_level }}
                            </span>
                            <span class="classroom-code-tag">
                                {{ $load->subject->code }}
                            </span>
                        </div>

                        <div>
                            <a href="{{ route('teacher.assignments.index', ['class_id' => $load->id]) }}" class="classroom-card-title">
                                {{ $load->subject->name }}
                            </a>
                            @if($load->schoolYear)
                                <div class="classroom-card-subtitle">
                                    S.Y. {{ $load->schoolYear->name }}
                                </div>
                            @endif
                        </div>

                        {{-- Floating Teacher Monogram / Avatar --}}
                        <div class="teacher-badge-float" title="{{ Auth::user()->name }}">
                            @if(Auth::user()->avatar_url)
                                <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                            @else
                                {{ Auth::user()->initials }}
                            @endif
                            <span class="verified-dot" title="Subject Faculty"><i data-lucide="check" style="width:10px;height:10px;"></i></span>
                        </div>
                    </div>

                    <div class="classroom-card-body">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:14px;">
                                <div style="width:28px; height:28px; border-radius:50%; background:#eff6ff; display:flex; align-items:center; justify-content:center; overflow:hidden; border:1px solid #e2e8f0; font-size:0.68rem; font-weight:800; color:#07095a;">
                                    @if(Auth::user()->avatar_url)
                                        <img src="{{ Auth::user()->avatar_url }}" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        {{ Auth::user()->initials }}
                                    @endif
                                </div>
                                <span style="font-size:0.82rem; font-weight:700; color:#0f172a;">
                                    {{ Auth::user()->name }}
                                </span>
                            </div>

                            <div class="classroom-stats-row">
                                <div class="classroom-stat-item">
                                    <i data-lucide="users"></i>
                                    <span><strong>{{ $load->enrolled_students_count }}</strong> Enrolled Students</span>
                                </div>
                                <div class="classroom-stat-item">
                                    <i data-lucide="clipboard-list"></i>
                                    <span><strong>{{ $load->assignments_count }}</strong> Posted Tasks</span>
                                </div>
                            </div>
                        </div>

                        <div class="classroom-card-footer">
                            <a href="{{ route('teacher.assignments.create', ['class_id' => $load->id]) }}" style="font-size:0.8rem; font-weight:700; color:#64748b; text-decoration:none; display:inline-flex; align-items:center; gap:6px; transition: color 0.15s;" onmouseover="this.style.color='#07095a'" onmouseout="this.style.color='#64748b'">
                                <i data-lucide="plus-circle" style="width:15px;height:15px;color:#b45309;"></i> New Task
                            </a>
                            <a href="{{ route('teacher.assignments.index', ['class_id' => $load->id]) }}" class="btn btn-sm btn-navy" style="font-size:0.8rem; font-weight:800; padding:8px 18px; border-radius:8px; background:linear-gradient(135deg, #07095a, #143a91); color:white; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                                Enter Classroom <i data-lucide="arrow-right" style="width:14px;height:14px;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@else
    {{-- ======================================================== --}}
    {{-- SPECIFIC CLASSROOM VIEW (STREAM / CLASSWORK & MEMBERS)   --}}
    {{-- ======================================================== --}}

    <a href="{{ route('teacher.assignments.index') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to All Classrooms
    </a>

    {{-- Header Banner --}}
    <div class="classroom-hero" style="background: {{ $selectedClass->banner_gradient ?? 'linear-gradient(135deg, #07095a 0%, #143a91 100%)' }};">
        <h1 class="classroom-hero-title">{{ $selectedClass->subject->name }}</h1>
        <div class="classroom-hero-meta">
            <span><strong>Course Code:</strong> {{ $selectedClass->subject->code }}</span>
            <span>&bull;</span>
            <span><strong>Grade Level:</strong> {{ $selectedClass->grade_level }}</span>
            @if($selectedClass->schoolYear)
                <span>&bull;</span>
                <span><strong>Academic Year:</strong> S.Y. {{ $selectedClass->schoolYear->name }}</span>
            @endif
            <span>&bull;</span>
            <span><i data-lucide="users" style="width:15px;height:15px;display:inline-block;vertical-align:middle;"></i> {{ $students->count() }} Registered Students</span>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="gc-tabs">
        <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'tab' => 'classwork', 'quarter' => $selectedQuarter]) }}" class="gc-tab {{ $activeTab === 'classwork' ? 'active' : '' }}">
            <i data-lucide="clipboard-list" style="width:16px;height:16px;"></i> Classwork & Tasks ({{ $assignments->count() }})
        </a>
        <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'tab' => 'people']) }}" class="gc-tab {{ $activeTab === 'people' ? 'active' : '' }}">
            <i data-lucide="users" style="width:16px;height:16px;"></i> Registered Members ({{ $students->count() }})
        </a>
    </div>

    @if($activeTab === 'people')
        {{-- ==================================================== --}}
        {{-- PEOPLE / MEMBERS TAB (AUTHENTIC REGISTERED ROSTER)   --}}
        {{-- ==================================================== --}}
        <div class="people-section">
            <h3 class="people-section-title">
                <span>Subject Faculty</span>
                <span style="font-size:0.78rem; font-weight:700; color:#64748b;">1 Instructor Assigned</span>
            </h3>
            <div class="people-item">
                <div style="display:flex; align-items:center; gap:14px;">
                    <div class="people-avatar">
                        @if(Auth::user()->avatar_url)
                            <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                        @else
                            {{ Auth::user()->initials }}
                        @endif
                    </div>
                    <div>
                        <div style="font-weight:800; font-size:0.94rem; color:#07095a;">{{ Auth::user()->name }}</div>
                        <div style="font-size:0.76rem; color:#64748b;">{{ Auth::user()->email }}</div>
                    </div>
                </div>
                <span style="font-size:0.72rem; font-weight:800; padding:4px 12px; border-radius:20px; background:rgba(7, 9, 90, 0.08); color:#07095a; border: 1px solid rgba(7, 9, 90, 0.15);">
                    Lead Faculty
                </span>
            </div>
        </div>

        <div class="people-section">
            <h3 class="people-section-title">
                <span>Enrolled Student Roster</span>
                <span style="font-size:0.78rem; font-weight:700; color:#64748b;">{{ $students->count() }} Enrolled</span>
            </h3>

            @if($students->isEmpty())
                <p style="color:#64748b; font-size:0.86rem; padding:12px 0;">No students are currently enrolled in {{ $selectedClass->grade_level }}.</p>
            @else
                @foreach($students as $student)
                    <div class="people-item">
                        <div style="display:flex; align-items:center; gap:14px;">
                            <div class="people-avatar">
                                @if($student->avatar_url)
                                    <img src="{{ $student->avatar_url }}" alt="{{ $student->display_name }}">
                                @else
                                    {{ $student->initials }}
                                @endif
                            </div>
                            <div>
                                <div style="font-weight:800; font-size:0.92rem; color:#0f172a;">
                                    {{ $student->display_name }}
                                </div>
                                <div style="font-size:0.76rem; color:#64748b; display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top: 2px;">
                                    @if($student->student_number)
                                        <span>Student ID: <strong>{{ $student->student_number }}</strong></span>
                                        <span>&bull;</span>
                                    @endif
                                    <span>LRN: <strong>{{ $student->lrn }}</strong></span>
                                    @if($student->gender)
                                        <span>&bull;</span>
                                        <span>Gender: {{ ucfirst($student->gender) }}</span>
                                    @endif
                                    @if($student->guardian_name)
                                        <span>&bull;</span>
                                        <span>Guardian: {{ $student->guardian_name }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div>
                            <span style="font-size:0.72rem; font-weight:800; padding:4px 12px; border-radius:20px; background:rgba(7, 9, 90, 0.06); color:#07095a; border: 1px solid rgba(7, 9, 90, 0.12);">
                                {{ ucfirst($student->enrollment_status) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

    @else
        {{-- ==================================================== --}}
        {{-- CLASSWORK TAB (ORGANIZED ASSIGNMENTS MANAGEMENT)     --}}
        {{-- ==================================================== --}}
        
        {{-- Search & Action Bar --}}
        <div class="assignment-filter-toolbar">
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; flex:1;">
                {{-- + Create Button with Dropdown --}}
                <div class="dropdown">
                    <button onclick="toggleCreateDropdown()" class="btn btn-navy" style="background:linear-gradient(135deg, #07095a, #143a91); color:white; font-weight:800; font-size:0.86rem; padding:10px 22px; border-radius:10px; border:none; display:inline-flex; align-items:center; gap:8px; cursor:pointer; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                        <i data-lucide="plus" style="width:18px;height:18px;"></i> Create <i data-lucide="chevron-down" style="width:14px;height:14px;"></i>
                    </button>
                    <div id="createDropdown" class="dropdown-content">
                        <a href="{{ route('teacher.assignments.create', ['class_id' => $selectedClass->id, 'type' => 'assignment']) }}" class="dropdown-item">
                            <i data-lucide="clipboard-list" style="color:#07095a; width:16px; height:16px;"></i> Assignment
                        </a>
                        <a href="{{ route('teacher.assignments.create', ['class_id' => $selectedClass->id, 'type' => 'activity']) }}" class="dropdown-item">
                            <i data-lucide="check-square" style="color:#b45309; width:16px; height:16px;"></i> Activity / Task
                        </a>
                        <a href="{{ route('teacher.assignments.create', ['class_id' => $selectedClass->id, 'type' => 'announcement']) }}" class="dropdown-item">
                            <i data-lucide="megaphone" style="color:#cf0707; width:16px; height:16px;"></i> Announcement / Notice
                        </a>
                    </div>
                </div>

                {{-- Live Search Input --}}
                <div class="search-input-wrap">
                    <i data-lucide="search"></i>
                    <input type="text" id="assignmentSearchInput" placeholder="Quick search task or topic..." onkeyup="filterAssignmentsList()">
                </div>
            </div>

            {{-- Quarter & Type Filters --}}
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                {{-- Term filter --}}
                <div class="filter-pills">
                    <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'all_quarters' => 1, 'type' => $typeFilter]) }}" class="filter-pill {{ request()->has('all_quarters') ? 'active' : '' }}">All Terms</a>
                    @for($q = 1; $q <= 3; $q++)
                        <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'quarter' => $q, 'type' => $typeFilter]) }}" class="filter-pill {{ (!request()->has('all_quarters') && $selectedQuarter == $q) ? 'active' : '' }}">
                            Term {{ $q }}
                        </a>
                    @endfor
                </div>

                {{-- Type filter --}}
                <div class="filter-pills" style="border-left:1.5px solid #e2e8f0; padding-left:10px;">
                    <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'quarter' => $selectedQuarter, 'type' => 'all']) }}" class="filter-pill {{ $typeFilter === 'all' ? 'active' : '' }}">All</a>
                    <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'quarter' => $selectedQuarter, 'type' => 'assignment']) }}" class="filter-pill {{ $typeFilter === 'assignment' ? 'active' : '' }}">Assignments</a>
                    <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'quarter' => $selectedQuarter, 'type' => 'activity']) }}" class="filter-pill {{ $typeFilter === 'activity' ? 'active' : '' }}">Activities</a>
                    <a href="{{ route('teacher.assignments.index', ['class_id' => $selectedClass->id, 'quarter' => $selectedQuarter, 'type' => 'announcement']) }}" class="filter-pill {{ $typeFilter === 'announcement' ? 'active' : '' }}">Materials</a>
                </div>
            </div>
        </div>

        {{-- Classwork List --}}
        @if($assignments->isEmpty())
            <div style="background:white; border:1px solid #e2e8f0; border-radius:16px; padding:48px 24px; text-align:center; box-shadow:0 4px 14px rgba(7, 9, 90, 0.02);">
                <div style="width:60px; height:60px; border-radius:50%; background:rgba(7, 9, 90, 0.05); color:#07095a; display:inline-flex; align-items:center; justify-content:center; margin-bottom:14px;">
                    <i data-lucide="folder-plus" style="width:26px;height:26px;"></i>
                </div>
                <h4 style="margin:0 0 6px 0; font-family:var(--font-heading); color:#07095a; font-weight:800;">No Classwork Posted Yet</h4>
                <p style="color:#64748b; max-width:400px; margin:0 auto 16px; font-size:0.84rem;">Click "+ Create" above to publish your first assignment, activity, or class announcement.</p>
                <a href="{{ route('teacher.assignments.create', ['class_id' => $selectedClass->id]) }}" class="btn btn-sm btn-navy" style="background:linear-gradient(135deg, #07095a, #143a91); color:white; font-weight:800; padding:9px 20px; border-radius:8px; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                    <i data-lucide="plus" style="width:14px;height:14px;"></i> Post First Task
                </a>
            </div>
        @else
            <div id="classworkContainer">
                @foreach($assignments as $item)
                    @php
                        $iconClass = match($item->type) {
                            'activity' => 'classwork-icon-activity',
                            'announcement' => 'classwork-icon-announcement',
                            default => 'classwork-icon-assignment',
                        };
                        $iconName = match($item->type) {
                            'activity' => 'check-square',
                            'announcement' => 'megaphone',
                            default => 'clipboard-list',
                        };
                    @endphp
                    <div class="classwork-item" data-search-title="{{ strtolower($item->title . ' ' . ($item->topic ?? '')) }}">
                        <div style="display:flex; align-items:center; gap:16px; flex:1; min-width:280px;">
                            <div class="classwork-icon {{ $iconClass }}">
                                <i data-lucide="{{ $iconName }}" style="width:22px;height:22px;"></i>
                            </div>

                            <div>
                                <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                                    <h4 class="classwork-title">{{ $item->title }}</h4>
                                    <span style="font-size:0.68rem; font-weight:800; background:#f1f5f9; color:#07095a; padding:3px 9px; border-radius:10px; text-transform:uppercase; letter-spacing:0.03em;">
                                        {{ $item->type_label }}
                                    </span>
                                    @if($item->quarter)
                                        <span style="font-size:0.68rem; font-weight:800; background:#fffbeb; color:#b45309; border: 1px solid #fde68a; padding:2px 8px; border-radius:10px;">
                                            Term {{ $item->quarter }}
                                        </span>
                                    @endif
                                </div>

                                <div class="classwork-meta">
                                    <span><i data-lucide="clock" style="width:12px;height:12px;display:inline-block;vertical-align:middle;color:#b45309;"></i> Due: <strong>{{ $item->due_date ? $item->due_date->format('M d, Y g:i A') : 'No due date' }}</strong></span>
                                    @if($item->attachment_name)
                                        <span>&bull;</span>
                                        <span style="color:#07095a; font-weight:700;"><i data-lucide="paperclip" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i> Reference Handout</span>
                                    @endif
                                    @if($item->topic)
                                        <span>&bull;</span>
                                        <span><i data-lucide="tag" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i> {{ $item->topic }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Status Metrics & Quick Action --}}
                        <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                            <div style="display:flex; gap:6px; align-items:center;">
                                <span class="status-badge-pill pill-done" title="Total students marked done">
                                    <i data-lucide="check" style="width:12px;height:12px;"></i> {{ $item->stats['done'] ?? 0 }} Done
                                </span>
                                <span class="status-badge-pill pill-missing" title="Total students missing or past due">
                                    <i data-lucide="alert-circle" style="width:12px;height:12px;"></i> {{ $item->stats['missing'] ?? 0 }} Missing
                                </span>
                            </div>

                            <div style="display:flex; align-items:center; gap:8px;">
                                <a href="{{ route('teacher.assignments.submissions', $item) }}" class="btn btn-sm btn-navy" style="font-size:0.78rem; font-weight:800; padding:8px 16px; border-radius:8px; background:linear-gradient(135deg, #07095a, #143a91); color:white; text-decoration:none; display:inline-flex; align-items:center; gap:6px; box-shadow: 0 2px 6px rgba(7, 9, 90, 0.12);">
                                    <i data-lucide="check-square" style="width:14px;height:14px;"></i> Mark Status
                                </a>
                                <a href="{{ route('teacher.assignments.edit', $item) }}" class="btn btn-sm" style="font-size:0.78rem; font-weight:700; padding:8px 12px; border-radius:8px; background:#f1f5f9; color:#334155; text-decoration:none; border: 1px solid #e2e8f0;" title="Edit Task">
                                    <i data-lucide="edit-3" style="width:14px;height:14px;"></i>
                                </a>
                                <form method="POST" action="{{ route('teacher.assignments.destroy', $item) }}" onsubmit="return confirm('Delete this classwork item permanently?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm" style="font-size:0.78rem; font-weight:700; padding:8px 12px; border-radius:8px; background:#fff1f2; color:#cf0707; border:1px solid #fecdd3; cursor:pointer;" title="Delete Task">
                                        <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
@endif

<script>
    function toggleCreateDropdown() {
        const dd = document.getElementById('createDropdown');
        if (dd) dd.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    window.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            const dd = document.getElementById('createDropdown');
            if (dd && dd.classList.contains('show')) {
                dd.classList.remove('show');
            }
        }
    });

    // Instant client-side search for classwork items
    function filterAssignmentsList() {
        const input = document.getElementById('assignmentSearchInput');
        if (!input) return;
        const filter = input.value.toLowerCase().trim();
        const items = document.querySelectorAll('#classworkContainer .classwork-item');
        items.forEach(item => {
            const title = item.getAttribute('data-search-title') || '';
            if (title.includes(filter)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>
@endsection
