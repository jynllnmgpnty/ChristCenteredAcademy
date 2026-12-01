@extends('layouts.dashboard')

@section('title', 'Grade Level Management - Admin')
@section('page_title', 'Grade Level Structure & Enrollees')

@section('content')
<style>
    .gl-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }

    .gl-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
    }

    .gl-card:hover {
        box-shadow: 0 12px 28px rgba(7, 9, 90, 0.09);
        transform: translateY(-4px);
        border-color: #cbd5e1;
    }

    .gl-card-header {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .gl-card-header h3 {
        color: #ffffff;
        margin: 0;
        font-size: 1.15rem;
        font-weight: 800;
    }

    .gl-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(255, 222, 27, 0.18);
        border: 1px solid rgba(255, 222, 27, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffde1b;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .gl-card-body {
        padding: 24px;
        flex: 1;
    }

    .gl-stat-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .gl-stat {
        text-align: center;
        flex: 1;
    }

    .gl-stat-num {
        font-size: 1.8rem;
        font-weight: 850;
        color: #07095a;
        line-height: 1.1;
    }

    .gl-stat-label {
        font-size: 0.72rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        margin-top: 6px;
    }

    .gl-divider {
        width: 1px;
        height: 40px;
        background: #e2e8f0;
        margin: 0 12px;
    }

    .gl-card-footer {
        padding: 12px 24px;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.82rem;
    }
</style>

<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; width: fit-content;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                    <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Curriculum Hierarchy</span>
                </div>
                @if($activeSchoolYear)
                    <a href="{{ route('admin.school-years.index') }}" class="admin-hero-pill" title="Manage Academic Years in Institutional Settings">
                        <i data-lucide="calendar" style="color: #ffde1b;"></i>
                        <span>Active Term: {{ $activeSchoolYear->name }}</span>
                    </a>
                @endif
            </div>
            <h1 class="admin-hero-title">Grade Level Management</h1>
            <p class="admin-hero-subtitle">
                Academic organization from Kindergarten through Grade 6, subject allotments, and section enrollments.
            </p>
        </div>
        <div class="admin-hero-actions">
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <div style="text-align: right; background: rgba(255, 255, 255, 0.12); padding: 8px 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.22); backdrop-filter: blur(8px);">
                    <div style="font-size: 1.4rem; font-weight: 850; color: #ffde1b; line-height: 1;">{{ $totalEnrolled }}</div>
                    <div style="font-size: 0.7rem; color: #ffffff; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; margin-top: 3px;">
                        {{ $selectedSchoolYearId === 'all' ? 'Cumulative Enrolled' : 'Total Enrolled (' . ($selectedSchoolYear->name ?? 'Current') . ')' }}
                    </div>
                </div>
                <div style="text-align: right; background: rgba(255, 255, 255, 0.12); padding: 8px 18px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.22); backdrop-filter: blur(8px);">
                    <div style="font-size: 1.4rem; font-weight: 850; color: #ffffff; line-height: 1;">{{ $totalCurriculumSubjects }}</div>
                    <div style="font-size: 0.7rem; color: rgba(255, 255, 255, 0.85); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; margin-top: 3px;">
                        Curriculum Subjects ({{ $totalAssignedLoads }} Assigned)
                    </div>
                </div>
            </div>
            <a href="{{ route('admin.assignments.index') }}" class="btn btn-gold btn-sm" style="font-weight: 800; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
                <i data-lucide="clipboard-list" style="width: 15px; height: 15px;"></i> Teaching Loads
            </a>
        </div>
    </div>

    {{-- Academic Year Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #eff6ff; display: flex; align-items: center; justify-content: center; color: #1e40af;">
                <i data-lucide="calendar" style="width: 18px; height: 18px;"></i>
            </div>
            <div>
                <div style="font-size: 0.88rem; font-weight: 800; color: #07095a;">Academic Year Filter</div>
                <div style="font-size: 0.76rem; color: #64748b;">
                    @if($selectedSchoolYearId === 'all')
                        Displaying cumulative enrollees and subjects across all academic terms
                    @elseif($selectedSchoolYear)
                        Displaying enrollees &amp; teaching loads for S.Y. {{ $selectedSchoolYear->name }} {{ $selectedSchoolYear->is_current ? '(Active Current)' : '(Archived)' }}
                    @endif
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.grade-levels.index') }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <select name="school_year_id" class="admin-select-pill" style="height: 40px; padding: 0 16px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 0.86rem; font-weight: 600; color: #1e293b; outline: none; cursor: pointer; background: #ffffff;" onchange="this.form.submit()">
                <option value="all" {{ $selectedSchoolYearId === 'all' ? 'selected' : '' }}>All Academic Years (Cumulative)</option>
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ (string)$selectedSchoolYearId === (string)$sy->id ? 'selected' : '' }}>
                        S.Y. {{ $sy->name }}{{ $sy->is_current ? ' (Current Active)' : ' (Archived)' }}
                    </option>
                @endforeach
            </select>
            @if($selectedSchoolYearId && (string)$selectedSchoolYearId !== (string)($activeSchoolYear?->id ?? ''))
                <a href="{{ route('admin.grade-levels.index') }}" class="btn btn-outline btn-sm" style="height: 40px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem;" title="Reset back to current active academic year">
                    <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> Reset to Active Term
                </a>
            @endif
        </form>
    </div>

    {{-- Historical Year Notice Banner --}}
    @if($selectedSchoolYear && !$selectedSchoolYear->is_current)
        <div style="padding: 12px 18px; border-radius: 12px; background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 0.88rem; font-weight: 600;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="archive" style="width: 18px; height: 18px; color: #d97706; flex-shrink: 0;"></i>
                <span>Viewing Historical Academic Year: <strong>{{ $selectedSchoolYear->name }}</strong>. All grade counts and enrollees reflect archived records.</span>
            </div>
            <a href="{{ route('admin.grade-levels.index') }}" style="font-size: 0.82rem; font-weight: 800; color: #07095a; text-decoration: none;">
                Back to Active Term ({{ $activeSchoolYear->name }}) &rarr;
            </a>
        </div>
    @endif

    {{-- Grade level cards grid --}}
    <div class="gl-grid">
        @foreach($gradeLevels as $gl)
        <a href="{{ route('admin.grade-levels.show', [urlencode($gl['name']), 'school_year_id' => $selectedSchoolYearId]) }}" class="gl-card">
            <div class="gl-card-header">
                <h3>{{ $gl['name'] }}</h3>
                <div class="gl-icon">
                    <i data-lucide="graduation-cap" style="width: 22px; height: 22px;"></i>
                </div>
            </div>
            <div class="gl-card-body">
                <div class="gl-stat-row">
                    <div class="gl-stat">
                        <div class="gl-stat-num">{{ $gl['student_count'] }}</div>
                        <div class="gl-stat-label">Enrolled Learners</div>
                    </div>
                    <div class="gl-divider"></div>
                    <div class="gl-stat">
                        <div class="gl-stat-num">{{ $gl['subject_count'] }}</div>
                        <div class="gl-stat-label">Curriculum Subjects</div>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px; font-weight: 600;">
                            {{ $gl['assigned_count'] }} assigned load{{ $gl['assigned_count'] === 1 ? '' : 's' }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="gl-card-footer">
                @if($gl['pending_count'] > 0)
                    <span class="admin-badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                        {{ $gl['pending_count'] }} pending
                    </span>
                @elseif($gl['assigned_count'] === $gl['subject_count'] && $gl['subject_count'] > 0)
                    <span class="admin-badge badge-success" style="font-size: 0.74rem;">
                        <i data-lucide="check" style="width: 12px; height: 12px;"></i> Fully Assigned
                    </span>
                @elseif($gl['assigned_count'] > 0)
                    <span class="admin-badge" style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size: 0.74rem;">
                        {{ $gl['assigned_count'] }} of {{ $gl['subject_count'] }} Loads Assigned
                    </span>
                @else
                    <span class="admin-badge" style="background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; font-size: 0.74rem;">
                        {{ $gl['subject_count'] }} Curriculum Subjects
                    </span>
                @endif
                <span style="color: #07095a; font-size: 0.8rem; font-weight: 800; display: flex; align-items: center; gap: 4px;">
                    View Grade <i data-lucide="arrow-right" style="width: 13px; height: 13px;"></i>
                </span>
            </div>
        </a>
        @endforeach
    </div>
</div>
@endsection
