@extends('layouts.dashboard')

@section('title', 'Grades - Parent Portal')
@section('page_title', 'Student Grades')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }
    .child-selector-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9999px;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 800;
        transition: all 0.2s ease;
    }
    .child-selector-pill.active {
        background: #07095a;
        color: #ffffff;
        border: 1.5px solid #07095a;
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.2);
    }
    .child-selector-pill.inactive {
        background: white;
        border: 1.5px solid #e2e8f0;
        color: #64748b;
    }
    .child-selector-pill.inactive:hover {
        background: #f8fafc;
        border-color: #07095a;
        color: #07095a;
        transform: translateY(-1px);
    }
</style>

@php
    $currentYearName = $schoolYears->firstWhere('id', (int)$selectedSchoolYearId)?->name ?? $student?->schoolYear?->name ?? '2026–2027';
@endphp

{{-- Back Button & Toolbar --}}
<div class="no-print" style="margin-bottom: var(--space-md);">
    <div style="margin-bottom: 14px;">
        <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 18px 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; border-left: 5px solid #07095a;">
        <div>
            <h4 style="margin: 0 0 4px 0; font-size: 1.2rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; letter-spacing: -0.01em;">
                Official Progress Report Card (SF 9)
            </h4>
            <p style="color: #cf0707; margin: 0; font-size: 0.9rem; font-weight: 800; letter-spacing: 0.02em;">
                A.Y. {{ $currentYearName }} &bull; DepEd Form 138 Record
            </p>
        </div>

        @if($student)
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if($students->count() > 1)
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        @foreach($students as $item)
                            <a href="{{ route('parent.grades.index', ['student_id' => $item->id]) }}" 
                               class="child-selector-pill {{ ($student && $student->id === $item->id) ? 'active' : 'inactive' }}">
                                <i data-lucide="user" style="width: 13px; height: 13px;"></i>
                                <span>{{ $item->full_name }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #07095a; border-radius: 9999px; font-size: 0.82rem; font-weight: 800; color: #ffffff;">
                        <i data-lucide="user" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                        <span>{{ $student->full_name }}</span>
                        <span style="opacity: 0.8; font-size: 0.74rem; font-weight: 500;">({{ $student->grade_level }})</span>
                    </div>
                @endif

                @if($schoolYears->count() > 1)
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-size: 0.8rem; font-weight: 800; color: #07095a;">S.Y.:</span>
                        <select onchange="window.location.href = this.value;" style="padding: 6px 12px; font-size: 0.84rem; border: 1.5px solid #07095a; border-radius: 20px; background: white; font-weight: 800; color: #07095a; cursor: pointer; outline: none;">
                            @foreach($schoolYears as $sy)
                                <option value="{{ route('parent.grades.index', ['student_id' => $student->id, 'school_year_id' => $sy->id]) }}" {{ (int)$selectedSchoolYearId === $sy->id ? 'selected' : '' }}>
                                    A.Y. {{ $sy->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: rgba(7, 9, 90, 0.06); border: 1px solid rgba(7, 9, 90, 0.15); border-radius: 20px; font-size: 0.78rem; font-weight: 800; color: #07095a;">
                    <i data-lucide="eye" style="width: 14px; height: 14px; color: #cf0707;"></i> View Only
                </span>
            </div>
        @endif
    </div>
</div>

@if(!$student)
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 36px 24px; text-align: center; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
        <i data-lucide="user-x" style="width: 44px; height: 44px; color: #cf0707; margin-bottom: 12px;"></i>
        <h4 style="margin: 0 0 6px 0; font-size: 1.1rem; font-weight: 800; color: #07095a;">No Linked Students Found</h4>
        <p style="margin: 0; color: #64748b; font-size: 0.88rem;">Please contact the school registrar to link your student profile to your parent account.</p>
    </div>
@else
    {{-- Privacy, Anti-Screenshot & Social Media Warning Banner --}}
    @include('partials.grade_privacy_warning')

    @if($gradesForYear->isEmpty())
        <div class="no-print" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 14px; padding: 14px 18px; margin-bottom: var(--space-md); display: flex; align-items: center; gap: 12px; font-size: 0.88rem; color: #92400e;">
            <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: #cf0707; flex-shrink: 0;"></i>
            <span>Grades for <strong>{{ $student->full_name }}</strong> for this school year are currently being encoded by teachers and will appear below once finalized and published.</span>
        </div>
    @endif

    {{-- Official SF 9 Report Card Sheet Protected by Anti-Capture Shield --}}
    <div id="grade-card-shield-container" class="grade-card-shield-wrapper">
        @include('partials.screen_capture_shield', ['student' => $student])

        @include('partials.sf9_card', [
            'student' => $student,
            'cardType' => $cardType,
            'teacher' => $teacher,
            'gradeWord' => $gradeWord,
            'gradesList' => $gradesForYear,
        ])
    </div>

<style>
@media print {
    body * {
        visibility: hidden !important;
    }
    body:before {
        content: "Official printed copies of the SF 9 Progress Report Card are issued directly by the Registrar's Office.";
        visibility: visible !important;
        display: block !important;
        text-align: center;
        margin-top: 50px;
        font-family: sans-serif;
        font-size: 14pt;
        color: #333;
    }
}
</style>
@endif

@endsection
