@extends('layouts.dashboard')

@section('title', 'Edit Teaching Load - Admin')
@section('page_title', 'Edit Teaching Load')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.assignments.index') }}" style="color: var(--navy-light); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Teaching Loads
    </a>
</div>

<div class="card" style="max-width: 650px; margin: 0 auto; padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
        <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a;">
            <i data-lucide="edit-3" style="width: 22px; height: 22px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #07095a;">Edit Teaching Load</h2>
            <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.85rem;">Modify the grade level, assigned subject, faculty instructor, or academic school year.</p>
        </div>
    </div>

    @if($errors->any())
        <div style="background: rgba(207, 7, 7, 0.06); border: 1px solid #cf0707; padding: 14px 16px; border-radius: 10px; margin-bottom: 20px;">
            <ul style="color: #cf0707; margin: 0 0 0 20px; padding: 0; font-size: 0.85rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.assignments.update', $assignment) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Step 1: Grade Level Selection --}}
        <div style="margin-bottom: 20px;">
            <label for="grade_level" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                1. Grade Level <span style="color:#cf0707;">*</span>
            </label>
            <select name="grade_level" id="grade_level" required style="width: 100%; padding: 10px 14px; border: 2px solid #cbd5e1; border-radius: 10px; font-size: 0.92rem; font-weight: 600; color: #0f172a; background-color: #f8fafc;">
                <option value="">-- Choose Grade Level --</option>
                @foreach($gradeLevels as $level)
                    <option value="{{ $level }}" {{ old('grade_level', $assignment->grade_level) == $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
        </div>

        {{-- Step 2: Subject (Filtered by Grade Level) --}}
        <div style="margin-bottom: 20px;">
            <label for="subject_id" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                2. Select Subject <span style="color:#cf0707;">*</span>
            </label>
            <select name="subject_id" id="subject_id" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #0f172a;">
                <option value="">-- Choose Subject --</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" data-grade="{{ $subject->grade_level }}" {{ old('subject_id', $assignment->subject_id) == $subject->id ? 'selected' : '' }}>
                        {{ $subject->name }} ({{ $subject->grade_level }})
                    </option>
                @endforeach
            </select>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            {{-- Step 3: Teacher --}}
            <div>
                <label for="teacher_id" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                    3. Select Teacher <span style="font-weight: 600; color: #64748b; font-size: 0.78rem;">(Optional for Arrival / Break)</span>
                </label>
                <select name="teacher_id" id="teacher_id" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #0f172a;">
                    <option value="">-- No Teacher (Arrival Time / Break / Routine) --</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ old('teacher_id', $assignment->teacher_id) == $teacher->id ? 'selected' : '' }}>
                            {{ $teacher->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Step 4: School Year --}}
            <div>
                <label for="school_year_id" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                    4. School Year <span style="color:#cf0707;">*</span>
                </label>
                <select name="school_year_id" id="school_year_id" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #0f172a;">
                    <option value="">-- Choose School Year --</option>
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ old('school_year_id', $assignment->school_year_id) == $sy->id ? 'selected' : '' }}>
                            {{ $sy->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
            <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline" style="font-weight: 600;">Cancel</a>
            <button type="submit" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; font-weight: 700;">
                <i data-lucide="check" style="width: 17px; height: 17px;"></i> Update Teaching Load
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var gradeSelect = document.getElementById('grade_level');
    var subjectSelect = document.getElementById('subject_id');

    function normalizeGrade(str) {
        if (!str) return '';
        var s = str.toString().trim().toLowerCase();
        if (s === 'kinder' || s === 'kindergarten') return 'kindergarten';
        return s;
    }

    function filterSubjectDropdown() {
        var selectedGrade = normalizeGrade(gradeSelect.value);
        var options = subjectSelect.querySelectorAll('option');

        options.forEach(function (opt) {
            if (!opt.value) return; // keep the placeholder
            var optGrade = normalizeGrade(opt.getAttribute('data-grade'));
            if (!selectedGrade || optGrade === selectedGrade) {
                opt.hidden = false;
                opt.disabled = false;
            } else {
                opt.hidden = true;
                opt.disabled = true;
            }
        });

        // If currently selected option is hidden, reset selection
        var selectedOpt = subjectSelect.options[subjectSelect.selectedIndex];
        if (selectedOpt && selectedOpt.value && selectedOpt.hidden) {
            subjectSelect.value = '';
        }
    }

    gradeSelect.addEventListener('change', filterSubjectDropdown);
    filterSubjectDropdown();
});
</script>
@endsection
