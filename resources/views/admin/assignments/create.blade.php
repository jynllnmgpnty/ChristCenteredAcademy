@extends('layouts.dashboard')

@section('title', 'Add Teaching Load - Admin')
@section('page_title', 'Create Teaching Load')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.assignments.index') }}" style="color: var(--navy-light); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Teaching Loads
    </a>
</div>

<div class="card" style="max-width: 760px; margin: 0 auto; padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
        <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a;">
            <i data-lucide="book-open-check" style="width: 22px; height: 22px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #07095a;">Assign Teaching Loads</h2>
            <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.85rem;">Select grade level first to filter subjects, then pick one or multiple subjects for the instructor.</p>
        </div>
    </div>

    @if($errors->any())
        <div style="background: rgba(207, 7, 7, 0.06); border: 1px solid #cf0707; padding: 14px 16px; border-radius: 10px; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 8px; color: #cf0707; font-weight: 700; font-size: 0.9rem; margin-bottom: 6px;">
                <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul style="color: #cf0707; margin: 0 0 0 20px; padding: 0; font-size: 0.85rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.assignments.store') }}" method="POST" id="teachingLoadForm">
        @csrf

        {{-- Step 1: Grade Level Selection FIRST --}}
        <div style="margin-bottom: 20px;">
            <label for="grade_level" style="display: flex; align-items: center; justify-content: space-between; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                <span>1. Select Grade Level <span style="color:#cf0707;">*</span></span>
                <span style="font-size: 0.75rem; font-weight: 600; color: #143a91; background: #e0e7ff; padding: 2px 8px; border-radius: 12px;">Step 1: Required First</span>
            </label>
            <select name="grade_level" id="grade_level" required style="width: 100%; padding: 10px 14px; border: 2px solid #cbd5e1; border-radius: 10px; font-size: 0.92rem; font-weight: 600; color: #0f172a; background-color: #f8fafc; transition: all 0.2s ease;">
                <option value="">-- Choose Grade Level First --</option>
                @foreach($gradeLevels as $level)
                    <option value="{{ $level }}" {{ old('grade_level') == $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
            <small style="display: block; color: #64748b; font-size: 0.78rem; margin-top: 5px;">
                Selecting a grade level (e.g. <strong>Grade 5</strong>) will dynamically filter the subject list to display only that grade's curriculum.
            </small>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
            {{-- Step 2: Select Teacher --}}
            <div>
                <label for="teacher_id" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                    2. Select Teacher (Faculty) <span style="font-weight: 600; color: #64748b; font-size: 0.78rem;">(Optional for Arrival / Break)</span>
                </label>
                <select name="teacher_id" id="teacher_id" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #0f172a;">
                    <option value="">-- No Teacher (Arrival Time / Break / Routine) --</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ old('teacher_id') == $teacher->id ? 'selected' : '' }}>
                            {{ $teacher->name }} {{ $teacher->email ? '(' . $teacher->email . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Step 3: School Year --}}
            <div>
                <label for="school_year_id" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.88rem;">
                    3. School Year <span style="color:#cf0707;">*</span>
                </label>
                <select name="school_year_id" id="school_year_id" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #0f172a;">
                    <option value="">-- Choose School Year --</option>
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ old('school_year_id', optional($schoolYears->first())->id) == $sy->id ? 'selected' : '' }}>
                            {{ $sy->name }} {{ $sy->is_active ? '(Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Step 4: Multi-Subject Selection with Dynamic Filtering --}}
        <div style="margin-bottom: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                <label style="font-weight: 700; color: #1e293b; font-size: 0.88rem; margin: 0;">
                    4. Select Subject(s) <span style="color:#cf0707;">*</span>
                    <span style="font-size: 0.75rem; font-weight: 500; color: #64748b;">(Multiple selection enabled)</span>
                </label>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="selectAllBtn" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.75rem; font-weight: 700;" disabled>
                        Select All
                    </button>
                    <button type="button" id="deselectAllBtn" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.75rem; font-weight: 700;" disabled>
                        Clear
                    </button>
                    <span id="selectedCountBadge" style="background: #07095a; color: #ffffff; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">
                        0 Selected
                    </span>
                </div>
            </div>

            {{-- Empty State when no grade selected --}}
            <div id="noGradeNotice" style="padding: 32px 20px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 12px; text-align: center; color: #64748b;">
                <i data-lucide="layers" style="width: 36px; height: 36px; color: #94a3b8; margin-bottom: 8px;"></i>
                <div style="font-weight: 700; color: #334155; font-size: 0.95rem; margin-bottom: 4px;">Please Select a Grade Level First</div>
                <div style="font-size: 0.82rem; color: #64748b; max-width: 400px; margin: 0 auto;">
                    Choose a grade level in step 1 above to reveal its corresponding subjects for multi-selection.
                </div>
            </div>

            {{-- Subject Picker Wrapper (Shown when grade is selected) --}}
            <div id="subjectPickerWrapper" style="display: none;">
                {{-- Quick Filter Input --}}
                <div style="margin-bottom: 10px; position: relative;">
                    <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8;"></i>
                    <input type="text" id="subjectFilterInput" placeholder="Quick search within filtered subjects..." style="width: 100%; padding: 8px 12px 8px 34px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.84rem; box-sizing: border-box; background: #ffffff;">
                </div>

                {{-- Scrollable Checkbox Card Grid --}}
                <div id="subjectsListContainer" style="max-height: 280px; overflow-y: auto; padding: 6px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; display: flex; flex-direction: column; gap: 6px;">
                    @php
                        $oldSelected = (array) old('subject_ids', []);
                    @endphp
                    @foreach($subjects as $subject)
                        <label class="subject-card" data-grade="{{ $subject->grade_level }}" data-search="{{ strtolower($subject->name) }}" style="display: none; align-items: center; gap: 12px; padding: 10px 14px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; transition: all 0.15s ease;">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="subject-checkbox" {{ in_array($subject->id, $oldSelected) ? 'checked' : '' }} style="width: 18px; height: 18px; cursor: pointer; accent-color: #07095a;">
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span style="font-weight: 700; color: #1e293b; font-size: 0.88rem;">
                                        {{ $subject->name }}
                                    </span>
                                    @if($subject->code)
                                        <span style="font-size: 0.72rem; font-weight: 700; color: #64748b; background: #e2e8f0; padding: 2px 6px; border-radius: 4px;">
                                            {{ $subject->code }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span style="font-size: 0.74rem; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 3px 8px; border-radius: 6px; white-space: nowrap;">
                                {{ $subject->grade_level }}
                            </span>
                        </label>
                    @endforeach

                    <div id="noSubjectsForGrade" style="display: none; padding: 24px; text-align: center; color: #64748b; font-size: 0.85rem;">
                        No subjects found matching this grade level.
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top: 28px; padding-top: 16px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
            <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline" style="font-weight: 600;">Cancel</a>
            <button type="submit" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; font-weight: 700;">
                <i data-lucide="check-circle" style="width: 17px; height: 17px;"></i> Save Teaching Load(s)
            </button>
        </div>
    </form>
</div>

<style>
    .subject-card:hover {
        border-color: #94a3b8 !important;
        background: #fafafa !important;
    }
    .subject-card.is-checked {
        border-color: #07095a !important;
        background: #f0f4ff !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var gradeSelect = document.getElementById('grade_level');
    var noGradeNotice = document.getElementById('noGradeNotice');
    var subjectPickerWrapper = document.getElementById('subjectPickerWrapper');
    var subjectCards = document.querySelectorAll('.subject-card');
    var filterInput = document.getElementById('subjectFilterInput');
    var selectAllBtn = document.getElementById('selectAllBtn');
    var deselectAllBtn = document.getElementById('deselectAllBtn');
    var countBadge = document.getElementById('selectedCountBadge');
    var noSubjectsForGrade = document.getElementById('noSubjectsForGrade');

    function normalizeGrade(str) {
        if (!str) return '';
        var s = str.toString().trim().toLowerCase();
        if (s === 'kinder' || s === 'kindergarten') return 'kindergarten';
        return s;
    }

    function updateCount() {
        var checkedCount = 0;
        subjectCards.forEach(function (card) {
            var cb = card.querySelector('.subject-checkbox');
            if (cb && cb.checked) {
                checkedCount++;
                card.classList.add('is-checked');
            } else {
                card.classList.remove('is-checked');
            }
        });
        countBadge.textContent = checkedCount + ' Selected';
    }

    function filterSubjects() {
        var selectedGrade = normalizeGrade(gradeSelect.value);
        var searchTerm = (filterInput.value || '').trim().toLowerCase();

        if (!selectedGrade) {
            noGradeNotice.style.display = 'block';
            subjectPickerWrapper.style.display = 'none';
            selectAllBtn.disabled = true;
            deselectAllBtn.disabled = true;

            // Uncheck any hidden cards
            subjectCards.forEach(function (card) {
                var cb = card.querySelector('.subject-checkbox');
                if (cb) cb.checked = false;
                card.style.display = 'none';
            });
            updateCount();
            return;
        }

        noGradeNotice.style.display = 'none';
        subjectPickerWrapper.style.display = 'block';
        selectAllBtn.disabled = false;
        deselectAllBtn.disabled = false;

        var visibleCount = 0;

        subjectCards.forEach(function (card) {
            var cardGrade = normalizeGrade(card.dataset.grade);
            var cardSearch = card.dataset.search || '';
            var cb = card.querySelector('.subject-checkbox');

            if (cardGrade === selectedGrade) {
                if (!searchTerm || cardSearch.indexOf(searchTerm) !== -1) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            } else {
                // If not in this grade, hide and uncheck
                card.style.display = 'none';
                if (cb && cb.checked) {
                    cb.checked = false;
                }
            }
        });

        if (visibleCount === 0) {
            noSubjectsForGrade.style.display = 'block';
        } else {
            noSubjectsForGrade.style.display = 'none';
        }

        updateCount();
    }

    // Grade change event
    gradeSelect.addEventListener('change', function () {
        // Clear search input on grade switch
        filterInput.value = '';
        filterSubjects();
    });

    // Search filter event
    filterInput.addEventListener('input', function () {
        var selectedGrade = normalizeGrade(gradeSelect.value);
        var searchTerm = this.value.trim().toLowerCase();
        var visibleCount = 0;

        subjectCards.forEach(function (card) {
            var cardGrade = normalizeGrade(card.dataset.grade);
            var cardSearch = card.dataset.search || '';
            if (cardGrade === selectedGrade) {
                if (!searchTerm || cardSearch.indexOf(searchTerm) !== -1) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            }
        });

        noSubjectsForGrade.style.display = (visibleCount === 0) ? 'block' : 'none';
    });

    // Checkbox toggle changes
    subjectCards.forEach(function (card) {
        var cb = card.querySelector('.subject-checkbox');
        if (cb) {
            cb.addEventListener('change', updateCount);
        }
    });

    // Select All Visible
    selectAllBtn.addEventListener('click', function () {
        var selectedGrade = normalizeGrade(gradeSelect.value);
        subjectCards.forEach(function (card) {
            if (card.style.display !== 'none' && normalizeGrade(card.dataset.grade) === selectedGrade) {
                var cb = card.querySelector('.subject-checkbox');
                if (cb) cb.checked = true;
            }
        });
        updateCount();
    });

    // Deselect All
    deselectAllBtn.addEventListener('click', function () {
        subjectCards.forEach(function (card) {
            var cb = card.querySelector('.subject-checkbox');
            if (cb) cb.checked = false;
        });
        updateCount();
    });

    // Initialize state on page load
    filterSubjects();
});
</script>
@endsection
