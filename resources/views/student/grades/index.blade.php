@extends('layouts.dashboard')

@section('title', 'Report Card - ' . $student->full_name)
@section('page_title', 'Report Card')

@section('content')
@php
    $currentYearName = $schoolYears->firstWhere('id', (int)$selectedSchoolYearId)?->name ?? $student->schoolYear?->name ?? '2024–2025';
@endphp

{{-- Back Button & Toolbar --}}
<div class="no-print" style="margin-bottom: var(--space-md);">
    <div style="margin-bottom: 14px;">
        <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 16px 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; border-left: 5px solid #07095a;">
        <div>
            <h4 style="margin: 0 0 4px 0; font-size: 1.2rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; letter-spacing: -0.01em;">
                Report Card
            </h4>
            <p style="color: #cf0707; margin: 0; font-size: 0.9rem; font-weight: 800; letter-spacing: 0.02em;">
                A.Y. {{ $currentYearName }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            @if($schoolYears->count() > 1)
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.8rem; font-weight: 800; color: #07095a;">School Year:</span>
                    <select onchange="window.location.href = this.value;" style="padding: 6px 12px; font-size: 0.84rem; border: 1.5px solid #07095a; border-radius: 20px; background: white; font-weight: 800; color: #07095a; cursor: pointer; outline: none;">
                        @foreach($schoolYears as $sy)
                            <option value="{{ request()->fullUrlWithQuery(['school_year_id' => $sy->id]) }}" {{ (int)$selectedSchoolYearId === $sy->id ? 'selected' : '' }}>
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
    </div>
</div>

{{-- Privacy, Anti-Screenshot & Social Media Warning Banner --}}
@include('partials.grade_privacy_warning')

@if($gradesForYear->isEmpty())
    <div class="no-print" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 14px; padding: 14px 18px; margin-bottom: var(--space-md); display: flex; align-items: center; gap: 12px; font-size: 0.88rem; color: #92400e;">
        <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: #cf0707; flex-shrink: 0;"></i>
        <span>Grades for this grading period are currently being prepared by your subject teachers. Your official marks will appear below as soon as they are finalized.</span>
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
@endsection
