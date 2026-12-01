@extends('layouts.dashboard')

@section('title', 'Add Class Schedule - Admin')
@section('page_title', 'Add Class Schedule')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.schedules.index') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Class Schedules</span>
    </a>
</div>

<div class="card" style="max-width: 720px; background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 28px; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
    <div style="margin-bottom: 22px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
        <h3 style="margin: 0 0 6px 0; font-family: var(--font-heading); color: #07095a; font-weight: 800; font-size: 1.25rem;">
            New Class Schedule Slot
        </h3>
        <p style="color: #64748b; margin: 0; font-size: 0.85rem;">
            Assign day(s) of week, meeting time, and room for a teaching load. Selecting multiple days will automatically generate schedule slots for each selected day.
        </p>
    </div>

    @if(isset($errors) && $errors->any())
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;">
            <div style="font-weight: 800; color: #991b1b; font-size: 0.88rem; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px; color: #cf0707;"></i>
                Please correct the following:
            </div>
            <ul style="color: #b91c1c; margin: 0 0 0 20px; font-size: 0.84rem; line-height: 1.5;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.schedules.store') }}" method="POST" id="createScheduleForm">
        @csrf

        {{-- Step 1: Filter by Grade Level --}}
        <div style="margin-bottom: 20px;">
            <label for="grade_filter" style="display: flex; align-items: center; justify-content: space-between; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                <span>Filter by Grade Level</span>
                <span style="font-size: 0.74rem; font-weight: 600; color: #143a91; background: #e0e7ff; padding: 2px 8px; border-radius: 10px;">Quick Filter</span>
            </label>
            <select id="grade_filter" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: #f8fafc; font-weight: 600; color: #0f172a;">
                <option value="">-- All Grade Levels (Choose to Filter) --</option>
                @foreach($gradeLevels as $level)
                    <option value="{{ $level }}" {{ ($selectedGrade ?? old('filter_grade')) == $level ? 'selected' : '' }}>
                        {{ $level }}
                    </option>
                @endforeach
            </select>
            <span style="display: block; font-size: 0.78rem; color: #64748b; margin-top: 4px;">
                Selecting a grade (e.g. <strong>Grade 5</strong>) instantly filters the teaching load options below to only that grade level.
            </span>
        </div>

        {{-- Step 2: Subject & Teacher Assignment Selection --}}
        <div style="margin-bottom: 20px;">
            <label for="subject_assignment_id" style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                Select Subject & Teacher Load <span style="color: #cf0707;">*</span>
            </label>
            <select name="subject_assignment_id" id="subject_assignment_id" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: white; font-weight: 600; color: #0f172a;">
                <option value="">Choose Teaching Load...</option>
                @foreach($allAssignments as $assignment)
                    @php
                        $isSelected = old('subject_assignment_id', $selectedAssignmentId) == $assignment->id;
                    @endphp
                    <option value="{{ $assignment->id }}" data-grade="{{ $assignment->grade_level }}" {{ $isSelected ? 'selected' : '' }}>
                        [{{ $assignment->grade_level }}] {{ $assignment->subject?->name }} — {{ $assignment->teacher?->name }} (A.Y. {{ $assignment->schoolYear?->name }})
                    </option>
                @endforeach
            </select>
            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 4px; flex-wrap: wrap; gap: 4px;">
                <span id="gradeFilterStatus" style="font-size: 0.78rem; font-weight: 700; color: #07095a; display: none;"></span>
                <span style="font-size: 0.78rem; color: #64748b;">
                    Don't see the subject/teacher? <a href="{{ route('admin.assignments.create') }}" style="color: #07095a; font-weight: 700; text-decoration: underline;">Create a teaching load first</a>.
                </span>
            </div>
        </div>

        {{-- Day(s) of the Week (Multi-Select Enabled) --}}
        <div style="margin-bottom: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                <label style="font-weight: 700; color: #07095a; font-size: 0.86rem; margin: 0;">
                    Select Day(s) of the Week <span style="color: #cf0707;">*</span>
                    <span style="font-size: 0.75rem; font-weight: 500; color: #64748b;">(Multiple selection enabled)</span>
                </label>
                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; margin-right: 2px;">Presets:</span>
                    <button type="button" class="btn btn-outline btn-sm day-preset-btn" data-preset="mon-fri" style="padding: 3px 8px; font-size: 0.72rem; font-weight: 700; border-radius: 6px;">Mon-Fri</button>
                    <button type="button" class="btn btn-outline btn-sm day-preset-btn" data-preset="mwf" style="padding: 3px 8px; font-size: 0.72rem; font-weight: 700; border-radius: 6px;">MWF</button>
                    <button type="button" class="btn btn-outline btn-sm day-preset-btn" data-preset="tth" style="padding: 3px 8px; font-size: 0.72rem; font-weight: 700; border-radius: 6px;">TTh</button>
                    <button type="button" class="btn btn-outline btn-sm day-preset-btn" data-preset="all" style="padding: 3px 8px; font-size: 0.72rem; font-weight: 700; border-radius: 6px;">All</button>
                    <button type="button" class="btn btn-outline btn-sm day-preset-btn" data-preset="clear" style="padding: 3px 8px; font-size: 0.72rem; font-weight: 700; border-radius: 6px;">Clear</button>
                </div>
            </div>

            @php
                $oldDays = (array) old('days_of_week', old('day_of_week') ? [old('day_of_week')] : []);
                $dayShortCodes = [
                    'Monday'    => 'MON',
                    'Tuesday'   => 'TUE',
                    'Wednesday' => 'WED',
                    'Thursday'  => 'THU',
                    'Friday'    => 'FRI',
                    'Saturday'  => 'SAT',
                ];
            @endphp

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 10px;">
                @foreach($daysOfWeek as $day)
                    @php
                        $isChecked = in_array($day, $oldDays);
                        $shortCode = $dayShortCodes[$day] ?? substr($day, 0, 3);
                    @endphp
                    <label for="day_check_{{ $loop->index }}" class="day-chip-label {{ $isChecked ? 'is-active' : '' }}">
                        <div style="display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%;">
                            <input type="checkbox" name="days_of_week[]" value="{{ $day }}" class="day-checkbox" id="day_check_{{ $loop->index }}" {{ $isChecked ? 'checked' : '' }} style="width: 17px; height: 17px; cursor: pointer; accent-color: #ffde1b;">
                            <span class="day-short-code" style="font-weight: 900; font-size: 0.95rem; letter-spacing: 0.05em;">
                                {{ $shortCode }}
                            </span>
                        </div>
                        <span class="day-full-name" style="font-size: 0.72rem; font-weight: 600; margin-top: 3px;">
                            {{ $day }}
                        </span>
                    </label>
                @endforeach
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 10px; flex-wrap: wrap; gap: 6px;">
                <span id="daysSelectedSummary" style="font-size: 0.82rem; font-weight: 700; color: #07095a;">
                    0 days selected
                </span>
                <span style="font-size: 0.75rem; color: #64748b;">
                    A timetable slot will be created for each selected day.
                </span>
            </div>
        </div>

        {{-- Time Range (Start and End) --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
            <div>
                <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                    Start Time <span style="color: #cf0707;">*</span>
                </label>
                <input type="time" name="start_time" value="{{ old('start_time', '07:00') }}" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; font-weight: 600;">
            </div>
            <div>
                <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                    End Time <span style="color: #cf0707;">*</span>
                </label>
                <input type="time" name="end_time" value="{{ old('end_time', '08:00') }}" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; font-weight: 600;">
            </div>
        </div>

        {{-- Room / Facility --}}
        <div style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <label style="font-weight: 700; color: #07095a; font-size: 0.86rem;">
                    Assigned Room or Shared Venue
                </label>
                <a href="{{ route('admin.rooms.index') }}" style="font-size: 0.78rem; font-weight: 700; color: #1d4ed8; text-decoration: none;">
                    + Manage Rooms &amp; Shared Venues
                </a>
            </div>
            @php
                $exclusiveRooms = isset($classrooms) ? $classrooms->where('is_shared', false) : collect();
                $sharedRooms = isset($classrooms) ? $classrooms->where('is_shared', true) : collect();
                $selectedRoom = old('room', 'Room 201');
            @endphp
            <select name="room" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: #fff;">
                <option value="">— Select Room or Venue —</option>
                @if($sharedRooms->isNotEmpty())
                    <optgroup label="For Everyone / Shared Venues (Multi-Class Allowed — No Room Conflict)">
                        @foreach($sharedRooms as $rm)
                            <option value="{{ $rm->room_number }}" {{ $selectedRoom === $rm->room_number ? 'selected' : '' }}>
                                {{ $rm->room_number }} (Shared — For Everyone)
                            </option>
                        @endforeach
                    </optgroup>
                @else
                    <optgroup label="For Everyone / Shared Venues (Multi-Class Allowed — No Room Conflict)">
                        <option value="Canteen" {{ $selectedRoom === 'Canteen' ? 'selected' : '' }}>Canteen (Shared — For Everyone)</option>
                        <option value="Ground Floor" {{ $selectedRoom === 'Ground Floor' ? 'selected' : '' }}>Ground Floor (Shared — For Everyone)</option>
                    </optgroup>
                @endif
                @if($exclusiveRooms->isNotEmpty())
                    <optgroup label="Exclusive Classrooms (1 Class at a Time — Conflict Checked)">
                        @foreach($exclusiveRooms as $rm)
                            <option value="{{ $rm->room_number }}" {{ $selectedRoom === $rm->room_number ? 'selected' : '' }}>
                                {{ $rm->room_number }}{{ $rm->grade_level ? ' (' . $rm->grade_level . ')' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                @else
                    <optgroup label="Exclusive Classrooms (1 Class at a Time — Conflict Checked)">
                        @foreach(['Room 101','Room 102','Room 103','Room 201','Room 202','Room 203','Room 204'] as $defRm)
                            <option value="{{ $defRm }}" {{ $selectedRoom === $defRm ? 'selected' : '' }}>{{ $defRm }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
            <span style="display: block; font-size: 0.78rem; color: #64748b; margin-top: 4px;">
                Venues marked <strong>Shared — For Everyone</strong> (such as Canteen and Ground Floor) allow multiple classes simultaneously without room conflict.
            </span>
        </div>

        {{-- Form Actions --}}
        <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid #f1f5f9;">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline" style="padding: 10px 20px;">
                Cancel
            </a>
            <button type="submit" class="btn btn-navy" style="padding: 10px 24px; font-weight: 800;">
                <i data-lucide="check" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;"></i>
                Save Class Schedule(s)
            </button>
        </div>
    </form>
</div>

<style>
    .day-chip-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 12px 8px;
        border: 2px solid #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
        color: #1e293b;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
    }
    .day-chip-label:hover {
        border-color: #07095a;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.08);
    }
    .day-chip-label .day-short-code {
        color: #07095a;
        transition: color 0.15s ease;
    }
    .day-chip-label .day-full-name {
        color: #64748b;
        transition: color 0.15s ease;
    }
    .day-chip-label:has(input:checked),
    .day-chip-label.is-active {
        border-color: #07095a !important;
        background: #07095a !important;
        color: #ffffff !important;
    }
    .day-chip-label:has(input:checked) .day-short-code,
    .day-chip-label.is-active .day-short-code {
        color: #ffde1b !important;
    }
    .day-chip-label:has(input:checked) .day-full-name,
    .day-chip-label.is-active .day-full-name {
        color: rgba(255, 255, 255, 0.9) !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var checkboxes = document.querySelectorAll('.day-checkbox');
    var summary = document.getElementById('daysSelectedSummary');
    var presetBtns = document.querySelectorAll('.day-preset-btn');
    var form = document.getElementById('createScheduleForm');

    function syncVisual(cb) {
        var label = cb.closest('.day-chip-label');
        if (!label) return;
        if (cb.checked) {
            label.classList.add('is-active');
            label.style.borderColor = '#07095a';
            label.style.background = '#07095a';
            label.style.color = '#ffffff';
            var sc = label.querySelector('.day-short-code');
            if (sc) sc.style.color = '#ffde1b';
            var fn = label.querySelector('.day-full-name');
            if (fn) fn.style.color = 'rgba(255,255,255,0.9)';
        } else {
            label.classList.remove('is-active');
            label.style.borderColor = '#cbd5e1';
            label.style.background = '#ffffff';
            label.style.color = '#1e293b';
            var sc = label.querySelector('.day-short-code');
            if (sc) sc.style.color = '#07095a';
            var fn = label.querySelector('.day-full-name');
            if (fn) fn.style.color = '#64748b';
        }
    }

    function updateSummary() {
        var selectedDays = [];
        checkboxes.forEach(function (cb) {
            syncVisual(cb);
            if (cb.checked) {
                selectedDays.push(cb.value);
            }
        });

        if (selectedDays.length === 0) {
            summary.textContent = '0 days selected (Please select at least 1 day)';
            summary.style.color = '#cf0707';
        } else {
            summary.textContent = selectedDays.length + ' day' + (selectedDays.length === 1 ? '' : 's') + ' selected: ' + selectedDays.join(', ');
            summary.style.color = '#07095a';
        }
    }

    // Pure change event listener on the checkboxes (handles native label clicks too!)
    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', updateSummary);
    });

    // Preset button handlers
    presetBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var preset = this.getAttribute('data-preset');
            var targetDays = [];

            if (preset === 'mon-fri') {
                targetDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            } else if (preset === 'mwf') {
                targetDays = ['Monday', 'Wednesday', 'Friday'];
            } else if (preset === 'tth') {
                targetDays = ['Tuesday', 'Thursday'];
            } else if (preset === 'all') {
                targetDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            } else if (preset === 'clear') {
                targetDays = [];
            }

            checkboxes.forEach(function (cb) {
                cb.checked = targetDays.indexOf(cb.value) !== -1;
            });

            updateSummary();
        });
    });

    // Client-side validation before submission
    if (form) {
        form.addEventListener('submit', function (e) {
            var checkedCount = 0;
            checkboxes.forEach(function (cb) {
                if (cb.checked) checkedCount++;
            });

            if (checkedCount === 0) {
                e.preventDefault();
                alert('Please select at least one day of the week for this class schedule.');
                var firstLabel = document.querySelector('.day-chip-label');
                if (firstLabel) firstLabel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    // Grade Level Filtering Logic
    var gradeFilter = document.getElementById('grade_filter');
    var assignmentSelect = document.getElementById('subject_assignment_id');
    var gradeFilterStatus = document.getElementById('gradeFilterStatus');

    function normalizeGrade(str) {
        if (!str) return '';
        var s = str.toString().trim().toLowerCase();
        if (s === 'kinder' || s === 'kindergarten') return 'kindergarten';
        return s;
    }

    function filterTeachingLoads() {
        if (!gradeFilter || !assignmentSelect) return;
        var selectedGrade = normalizeGrade(gradeFilter.value);
        var options = assignmentSelect.querySelectorAll('option');
        var matchingCount = 0;

        options.forEach(function (opt) {
            if (!opt.value) return; // Keep placeholder
            var optGrade = normalizeGrade(opt.getAttribute('data-grade'));
            if (!selectedGrade || optGrade === selectedGrade) {
                opt.hidden = false;
                opt.disabled = false;
                matchingCount++;
            } else {
                opt.hidden = true;
                opt.disabled = true;
            }
        });

        // If currently selected option is hidden, reset select value
        var currentSelected = assignmentSelect.options[assignmentSelect.selectedIndex];
        if (currentSelected && currentSelected.value && currentSelected.hidden) {
            assignmentSelect.value = '';
        }

        if (selectedGrade) {
            gradeFilterStatus.textContent = 'Showing ' + matchingCount + ' teaching load' + (matchingCount === 1 ? '' : 's') + ' for ' + gradeFilter.value;
            gradeFilterStatus.style.display = 'inline';
        } else {
            gradeFilterStatus.textContent = '';
            gradeFilterStatus.style.display = 'none';
        }
    }

    if (gradeFilter) {
        gradeFilter.addEventListener('change', filterTeachingLoads);
    }

    // Initial sync on load
    updateSummary();
    filterTeachingLoads();
});
</script>
@endsection
