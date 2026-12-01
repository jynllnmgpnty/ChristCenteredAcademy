@extends('layouts.dashboard')

@section('title', 'SF 9 Progress Report Card - ' . $student->first_name . ' ' . $student->last_name)

@section('content')
{{-- Non-printable Action & Control Toolbar --}}
<div class="no-print" style="margin-bottom: var(--space-lg); background: white; padding: 14px 20px; border-radius: var(--radius-md); box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div style="display: flex; align-items: center; gap: 14px;">
        <a href="{{ route('admin.students.show', $student) }}" style="color: var(--navy-dark); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Profile
        </a>
        <span style="color: var(--gray-300);">|</span>
        <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 0.85rem; font-weight: 600; color: var(--gray-600);">Template:</span>
            <div style="display: inline-flex; border: 1px solid var(--gray-300); border-radius: 6px; overflow: hidden;">
                <a href="{{ request()->fullUrlWithQuery(['card_type' => 'kindergarten']) }}" style="padding: 5px 12px; font-size: 0.82rem; text-decoration: none; font-weight: 600; {{ $cardType === 'kindergarten' ? 'background: #0f2c59; color: white;' : 'background: #f8fafc; color: #475569;' }}">
                    Kindergarten
                </a>
                <a href="{{ request()->fullUrlWithQuery(['card_type' => 'grade_1']) }}" style="padding: 5px 12px; font-size: 0.82rem; text-decoration: none; font-weight: 600; {{ $cardType === 'grade_1' ? 'background: #0f2c59; color: white;' : 'background: #f8fafc; color: #475569;' }}">
                    Grade 1
                </a>
                <a href="{{ request()->fullUrlWithQuery(['card_type' => 'grade_2_3']) }}" style="padding: 5px 12px; font-size: 0.82rem; text-decoration: none; font-weight: 600; {{ $cardType === 'grade_2_3' ? 'background: #0f2c59; color: white;' : 'background: #f8fafc; color: #475569;' }}">
                    Grade 2–3
                </a>
                <a href="{{ request()->fullUrlWithQuery(['card_type' => 'intermediate']) }}" style="padding: 5px 12px; font-size: 0.82rem; text-decoration: none; font-weight: 600; {{ $cardType === 'intermediate' ? 'background: #0f2c59; color: white;' : 'background: #f8fafc; color: #475569;' }}">
                    Grade 4–6
                </a>
            </div>
        </div>
    </div>

    <div style="display: flex; gap: 10px; align-items: center;">
        <button onclick="window.print()" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700;">
            <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Print SF 9 Report Card
        </button>
    </div>
</div>

{{-- Main Printable SF9 Report Card Component --}}
@include('partials.sf9_card', [
    'student' => $student,
    'cardType' => $cardType,
    'teacher' => $teacher,
    'gradeWord' => $gradeWord,
    'gradesList' => $gradesBySubject->flatten(),
])

@endsection
