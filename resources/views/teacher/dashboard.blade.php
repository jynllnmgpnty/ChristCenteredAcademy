@extends('layouts.dashboard')

@section('title', 'Faculty Portal - Teacher Dashboard')
@section('page_title', 'Faculty Overview')

@section('content')
<style>
    /* =========================================================
       FACULTY PORTAL — DASHBOARD MODERN CCA BRAND REDESIGN
       Palette: Navy (#07095a), Deep Blue (#143a91), Gold (#ffde1b), Red (#cf0707)
       ========================================================= */

    /* ─── Hero Welcome Banner ─── */
    .faculty-hero-banner {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        border-radius: 20px;
        padding: 30px 34px;
        color: white;
        position: relative;
        overflow: hidden;
        margin-bottom: 24px;
        box-shadow: 0 10px 30px -5px rgba(7, 9, 90, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .faculty-hero-banner::after {
        content: '';
        position: absolute;
        right: -20px;
        top: -30px;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.15) 0%, rgba(20, 58, 145, 0.05) 50%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .faculty-hero-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1.5px, transparent 1.5px);
        background-size: 16px 16px;
        opacity: 0.6;
        pointer-events: none;
    }

    .faculty-hero-content {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 26px;
        flex-wrap: wrap;
    }

    .faculty-avatar-box {
        width: 92px;
        height: 92px;
        border-radius: 50%;
        border: 4px solid #ffffff;
        background: #07095a;
        color: #ffde1b;
        overflow: hidden;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.25);
        font-family: var(--font-heading);
        font-weight: 900;
        font-size: 2.2rem;
    }

    .faculty-avatar-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .faculty-hero-info {
        flex: 1;
        min-width: 260px;
    }

    .faculty-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 4px 14px;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 8px;
    }

    .faculty-hero-title {
        font-family: var(--font-heading);
        font-size: 1.8rem;
        font-weight: 900;
        color: #ffffff;
        margin: 0 0 6px 0;
        letter-spacing: -0.01em;
    }

    .faculty-hero-sub {
        font-size: 0.88rem;
        color: rgba(255, 255, 255, 0.88);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    /* ─── Metric Service Cards ─── */
    .faculty-metrics-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .faculty-hero-banner {
            padding: 24px 22px;
        }
        .faculty-hero-content {
            gap: 20px;
        }
        .faculty-metrics-grid { grid-template-columns: repeat(2, 1fr); gap: 14px; }
    }
    @media (max-width: 768px) {
        .faculty-hero-banner {
            padding: 20px 18px;
        }
        .faculty-hero-content {
            flex-direction: column;
            text-align: center;
            align-items: center;
            gap: 16px;
        }
        .faculty-hero-info {
            min-width: 0 !important;
            width: 100%;
        }
        .faculty-hero-sub {
            justify-content: center;
        }
    }
    @media (max-width: 599px) {
        .faculty-hero-banner { padding: 18px 14px; border-radius: 18px; }
        .faculty-avatar-box { width: 72px; height: 72px; font-size: 1.6rem; border-width: 3px; }
        .faculty-hero-title { font-size: 1.3rem; margin-bottom: 6px; }
        .faculty-hero-badge { margin-bottom: 6px; font-size: 0.7rem; padding: 3px 12px; }
        .faculty-hero-sub { font-size: 0.8rem; gap: 10px; }
        .faculty-metrics-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 10px; }
        .faculty-metric-card { padding: 14px 12px; border-radius: 14px; min-height: 110px; }
        .metric-title { font-size: 0.68rem; }
        .metric-value { font-size: 1.5rem !important; }
        .metric-icon-wrap { width: 32px; height: 32px; border-radius: 8px; }
    }
    @media (max-width: 420px) {
        .faculty-hero-banner { padding: 14px 12px; border-radius: 14px; }
        .faculty-avatar-box { width: 64px; height: 64px; font-size: 1.45rem; }
        .faculty-hero-title { font-size: 1.18rem; }
    }

    .faculty-metric-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 20px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        text-decoration: none;
        color: inherit;
    }

    .faculty-metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.08);
    }

    .faculty-metric-card.loads { border-top: 4px solid #07095a; }
    .faculty-metric-card.tasks { border-top: 4px solid #f59e0b; }
    .faculty-metric-card.grades { border-top: 4px solid #143a91; }
    .faculty-metric-card.messages { border-top: 4px solid #cf0707; }

    .metric-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .metric-title {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }

    .metric-icon-wrap {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .faculty-metric-card.loads .metric-icon-wrap { background: rgba(7, 9, 90, 0.08); color: #07095a; }
    .faculty-metric-card.tasks .metric-icon-wrap { background: rgba(245, 158, 11, 0.12); color: #b45309; }
    .faculty-metric-card.grades .metric-icon-wrap { background: rgba(20, 58, 145, 0.1); color: #143a91; }
    .faculty-metric-card.messages .metric-icon-wrap { background: rgba(207, 7, 7, 0.1); color: #cf0707; }

    .metric-value {
        font-family: var(--font-heading);
        font-size: 1.7rem;
        font-weight: 900;
        line-height: 1.15;
        margin-bottom: 4px;
    }
    .faculty-metric-card.loads .metric-value { color: #07095a; }
    .faculty-metric-card.tasks .metric-value { color: #b45309; }
    .faculty-metric-card.grades .metric-value { color: #143a91; }
    .faculty-metric-card.messages .metric-value { color: #cf0707; }

    .metric-sub {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
    }

    /* ─── Teaching Loads Grid ─── */
    .teaching-loads-panel {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 24px 28px;
        margin-bottom: 24px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        border-left: 5px solid #07095a;
    }

    .panel-header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1.5px solid #f1f5f9;
    }

    .panel-header-title {
        margin: 0;
        font-family: var(--font-heading);
        font-size: 1.25rem;
        font-weight: 900;
        color: #07095a;
        letter-spacing: -0.01em;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .load-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .load-card-item {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.03);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .load-card-item:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.08);
        border-color: #07095a;
    }

    .load-badge-pill {
        font-size: 0.7rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 9999px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
    }

    .load-title {
        margin: 0 0 4px 0;
        font-family: var(--font-heading);
        font-size: 1.15rem;
        font-weight: 900;
        color: #07095a;
    }

    .btn-action-navy {
        background: #07095a;
        border: 1.5px solid #07095a;
        color: #ffffff !important;
        font-weight: 800;
        font-size: 0.78rem;
        padding: 8px 16px;
        border-radius: 9999px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.15);
    }

    .btn-action-navy:hover {
        background: #143a91;
        border-color: #143a91;
        color: #ffde1b !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
    }

    .btn-action-outline {
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #07095a;
        font-weight: 800;
        font-size: 0.78rem;
        padding: 8px 14px;
        border-radius: 9999px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s;
    }

    .btn-action-outline:hover {
        background: #f8fafc;
        border-color: #07095a;
        color: #07095a;
    }
</style>

@php
    $assignmentIds = $latestAssignments->pluck('id');
    $totalTasksCount = \App\Models\Assignment::whereIn('subject_assignment_id', $assignmentIds)->count();
    $teacherUnreadMessages = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
@endphp

{{-- 1. Modern Faculty Hero Welcome Banner --}}
<div class="faculty-hero-banner">
    <div class="faculty-hero-content">
        <div class="faculty-avatar-box">
            @if(Auth::user()->avatar_url)
                <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
            @else
                {{ Auth::user()->initials }}
            @endif
        </div>
        <div class="faculty-hero-info">
            <div class="faculty-hero-badge">
                <i data-lucide="shield-check" style="width:13px;height:13px;color:#ffde1b;"></i>
                CCA Registered Faculty Member
            </div>
            <h1 class="faculty-hero-title">Welcome back, {{ Auth::user()->name }}</h1>
            <div class="faculty-hero-sub">
                <span><i data-lucide="mail" style="width:14px;height:14px;color:#ffde1b;"></i> {{ Auth::user()->email }}</span>
                <span>&bull;</span>
                <span><i data-lucide="briefcase" style="width:14px;height:14px;color:#ffde1b;"></i> {{ $activeClassesCount }} Active Teaching Load{{ $activeClassesCount === 1 ? '' : 's' }}</span>
                <span>&bull;</span>
                <span><i data-lucide="calendar" style="width:14px;height:14px;color:#ffde1b;"></i> Academic Year 2026–2027</span>
            </div>
            <div style="margin-top: 12px; display:flex; gap:10px; flex-wrap:wrap;">
                <a href="{{ route('teacher.schedule.index') }}" style="background:#ffffff; color:#07095a; border-radius:20px; font-weight:800; font-size:0.75rem; text-decoration:none; padding:6px 14px; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 8px rgba(0,0,0,0.15);">
                    <i data-lucide="calendar-days" style="width:14px;height:14px;color:#07095a;"></i> View Teaching Schedule
                </a>
                <a href="{{ route('teacher.id-card') }}" style="background:#ffde1b; color:#07095a; border-radius:20px; font-weight:800; font-size:0.75rem; text-decoration:none; padding:6px 14px; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 8px rgba(0,0,0,0.2);">
                    <i data-lucide="credit-card" style="width:14px;height:14px;"></i> View Official Faculty ID
                </a>
            </div>
        </div>
    </div>
</div>

{{-- 2. Modern 4-Card Quick Metrics Grid --}}
<div class="faculty-metrics-grid">
    <a href="{{ route('teacher.assignments.index') }}" class="faculty-metric-card loads">
        <div class="metric-card-header">
            <span class="metric-title">Teaching Loads</span>
            <div class="metric-icon-badge">
                <i data-lucide="book-open" style="width:18px;height:18px;"></i>
            </div>
        </div>
        <div class="metric-value">{{ $activeClassesCount ?? 0 }}</div>
        <div class="metric-sub">Active course sections assigned</div>
    </a>

    <a href="{{ route('teacher.assignments.index') }}" class="faculty-metric-card tasks">
        <div class="metric-card-header">
            <span class="metric-title">Posted Classwork</span>
            <div class="metric-icon-badge">
                <i data-lucide="clipboard-list" style="width:18px;height:18px;"></i>
            </div>
        </div>
        <div class="metric-value">{{ $totalTasksCount ?? 0 }}</div>
        <div class="metric-sub">Assignments, tasks & materials</div>
    </a>

    <a href="{{ route('teacher.grades.index') }}" class="faculty-metric-card grades">
        <div class="metric-card-header">
            <span class="metric-title">Grade Encoding</span>
            <div class="metric-icon-badge">
                <i data-lucide="pen-tool" style="width:18px;height:18px;"></i>
            </div>
        </div>
        <div class="metric-value" style="font-size:1.35rem;">Q1 Active</div>
        <div class="metric-sub">DepEd SF 9 quarterly grading</div>
    </a>

    <a href="{{ route('teacher.messages.index') }}" class="faculty-metric-card messages">
        <div class="metric-card-header">
            <span class="metric-title">Parent Inquiries</span>
            <div class="metric-icon-badge">
                <i data-lucide="message-square" style="width:18px;height:18px;"></i>
            </div>
        </div>
        <div class="metric-value">{{ $teacherUnreadMessages }}</div>
        <div class="metric-sub">{{ $teacherUnreadMessages > 0 ? 'Unread message(s) awaiting reply' : 'All communications cleared' }}</div>
    </a>
</div>

{{-- 3. Official Teaching Loads & Classroom Stream --}}
<div class="teaching-loads-panel">
    <div class="panel-header-row">
        <div>
            <h4 class="panel-header-title">
                <i data-lucide="layers" style="width:20px;height:20px;color:#07095a;"></i>
                <span>Official Teaching Loads & Classrooms</span>
            </h4>
            <p style="margin:4px 0 0 0; color:#64748b; font-size:0.85rem;">Manage your assigned classrooms, post assignments, and evaluate student attendance.</p>
        </div>
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <a href="{{ route('teacher.schedule.index') }}" class="btn-action-outline">
                <i data-lucide="calendar-days" style="width:14px;height:14px;"></i>
                <span>Weekly Schedule</span>
            </a>
            <a href="{{ route('teacher.assignments.create') }}" class="btn-action-navy">
                <i data-lucide="plus" style="width:14px;height:14px;color:#ffde1b;"></i>
                <span>Create Classwork</span>
            </a>
            <a href="{{ route('teacher.assignments.index') }}" class="btn-action-outline">
                <span>View All Classrooms &rarr;</span>
            </a>
        </div>
    </div>

    @if(isset($latestAssignments) && $latestAssignments->count() > 0)
        <div class="load-cards-grid">
            @foreach($latestAssignments as $load)
                <div class="load-card-item">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <span class="load-badge-pill">
                                {{ $load->grade_level }}
                            </span>
                            <span style="font-size:0.75rem; font-weight:800; color:#64748b; font-family:monospace;">
                                {{ $load->subject->code }}
                            </span>
                        </div>
                        <h4 class="load-title">
                            {{ $load->subject->name }}
                        </h4>
                        @if($load->schoolYear)
                            <div style="font-size:0.78rem; color:#64748b; font-weight:600;">
                                S.Y. {{ $load->schoolYear->name }}
                            </div>
                        @endif
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:12px; border-top:1.5px solid #f1f5f9;">
                        <a href="{{ route('teacher.assignments.create', ['class_id' => $load->id]) }}" class="btn-action-outline" style="font-size:0.74rem;">
                            <i data-lucide="plus-circle" style="width:13px;height:13px;"></i> Task
                        </a>
                        <a href="{{ route('teacher.assignments.index', ['class_id' => $load->id]) }}" class="btn-action-navy" style="font-size:0.76rem;">
                            <span>Classroom</span>
                            <i data-lucide="arrow-right" style="width:13px;height:13px;"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div style="text-align:center; padding:36px 20px; color:#64748b;">
            <i data-lucide="book-x" style="width:40px;height:40px;color:#cf0707;margin-bottom:8px;"></i>
            <p style="margin:0; font-size:0.9rem; font-weight:700; color:#07095a;">No teaching loads assigned yet.</p>
            <p style="margin:4px 0 0; font-size:0.8rem;">Please contact the Academic Dean or Registrar to configure your teaching assignments.</p>
        </div>
    @endif
</div>
@endsection
