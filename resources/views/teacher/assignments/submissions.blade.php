@extends('layouts.dashboard')

@section('title', 'Classwork Status & Attendance')
@section('page_title', 'Classwork Status Marking')

@section('content')
<style>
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

    .gc-submissions-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .assignment-header-card {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: white;
        border-radius: 16px;
        padding: 26px 30px;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.12);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
        position: relative;
        overflow: hidden;
    }

    .stat-pill-box {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.22);
        padding: 10px 18px;
        border-radius: 12px;
        text-align: center;
        min-width: 95px;
    }

    .stat-pill-num {
        font-family: var(--font-heading);
        font-size: 1.45rem;
        font-weight: 800;
        color: #ffde1b;
        line-height: 1.1;
    }

    .stat-pill-lbl {
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 700;
        margin-top: 3px;
    }

    /* Roster Table */
    .roster-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
    }

    .roster-toolbar {
        padding: 16px 22px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #f8fafc;
    }

    .roster-table {
        width: 100%;
        border-collapse: collapse;
    }

    .roster-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 0.72rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid #e2e8f0;
        background: #fafbfd;
    }

    .roster-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.84rem;
    }

    .roster-table tr:hover td {
        background: #f8fafc;
    }

    .student-avatar-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: linear-gradient(135deg, #07095a, #2563eb);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
    }

    .student-avatar-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .status-badge-lg {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .badge-done { background: #eff6ff; color: #07095a; border: 1px solid #bfdbfe; }
    .badge-missing { background: #fef2f2; color: #cf0707; border: 1px solid #fecaca; }
    .badge-assigned { background: #fef9c3; color: #b45309; border: 1px solid #fde047; }
    .badge-graded { background: #f0fdf4; color: #15803d; border: 1px solid #86efac; }
    .badge-submitted { background: #eff6ff; color: #1e40af; border: 1px solid #93c5fd; }
    .badge-late { background: #fff7ed; color: #c2410c; border: 1px solid #fdba74; }

    .btn-status-done {
        background: #07095a;
        color: white;
        border: none;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
        box-shadow: 0 2px 4px rgba(7, 9, 90, 0.1);
    }
    .btn-status-done:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(7, 9, 90, 0.18);
    }

    .btn-status-missing {
        background: #cf0707;
        color: white;
        border: none;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
        box-shadow: 0 2px 4px rgba(207, 7, 7, 0.15);
    }
    .btn-status-missing:hover {
        background: #b91c1c;
        transform: translateY(-1px);
    }

    /* File Chip */
    .file-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 12px;
        text-decoration: none;
        transition: all 0.15s;
        max-width: 220px;
    }

    .file-chip:hover {
        border-color: #07095a;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.08);
    }

    .file-chip-icon {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .file-chip-icon.pdf { background: #fef2f2; color: #dc2626; }
    .file-chip-icon.doc { background: #eff6ff; color: #2563eb; }
    .file-chip-icon.img { background: #f0fdf4; color: #16a34a; }
    .file-chip-icon.default { background: #f1f5f9; color: #64748b; }

    .file-chip-name {
        font-size: 0.74rem;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
    }

    .file-chip-size {
        font-size: 0.66rem;
        color: #94a3b8;
    }

    /* Grade Display */
    .grade-display {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 0.92rem;
        color: #15803d;
    }

    .grade-display-max {
        font-size: 0.76rem;
        font-weight: 700;
        color: #64748b;
    }

    .grade-ungraded {
        font-size: 0.76rem;
        font-weight: 700;
        color: #94a3b8;
        font-style: italic;
    }

    /* Grade Button */
    .btn-grade {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.15s;
        background: linear-gradient(135deg, #15803d, #16a34a);
        color: white;
        border: none;
        box-shadow: 0 2px 6px rgba(21, 128, 61, 0.18);
    }

    .btn-grade:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(21, 128, 61, 0.25);
    }

    /* Grading Modal */
    .grading-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
        backdrop-filter: blur(4px);
        z-index: 1050;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .grading-modal-overlay.active {
        display: flex;
    }

    .grading-modal {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
    }

    .grading-modal-header {
        padding: 22px 26px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        background: #fafbfd;
        border-radius: 16px 16px 0 0;
    }

    .grading-modal-body {
        padding: 24px 26px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .grading-input-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .grading-input-group label {
        font-size: 0.76rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .grading-score-input {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .grading-score-input input[type="number"] {
        width: 100px;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 1.1rem;
        font-weight: 800;
        font-family: var(--font-heading);
        color: #07095a;
        text-align: center;
        transition: border-color 0.2s;
    }

    .grading-score-input input[type="number"]:focus {
        outline: none;
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    .grading-score-max {
        font-size: 1rem;
        font-weight: 700;
        color: #64748b;
    }

    .grading-feedback-textarea {
        width: 100%;
        min-height: 100px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 0.86rem;
        font-family: inherit;
        resize: vertical;
        transition: border-color 0.2s;
    }

    .grading-feedback-textarea:focus {
        outline: none;
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    .grading-save-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.2s;
        background: linear-gradient(135deg, #07095a, #1e40af);
        color: white;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    .grading-save-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.3);
    }

    .student-notes-snippet {
        font-size: 0.74rem;
        color: #64748b;
        font-style: italic;
        margin-top: 4px;
        max-width: 200px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>

<div class="gc-submissions-container">
    <a href="{{ route('teacher.assignments.index', ['class_id' => $classLoad->id]) }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Classroom ({{ $classLoad->subject->name }})
    </a>

    {{-- Header Banner --}}
    <div class="assignment-header-card">
        <div style="flex:1; min-width:280px;">
            <h2 style="margin:0 0 6px 0; font-family:var(--font-heading); font-size:1.45rem; color:white; font-weight:800;">
                {{ $assignment->title }}
            </h2>
            <div style="font-size:0.84rem; color:rgba(255,255,255,0.92); display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                <span><strong>Type:</strong> {{ $assignment->type_label }}</span>
                <span>&bull;</span>
                <span><strong>Term:</strong> Term {{ $assignment->quarter ?? 1 }}</span>
                <span>&bull;</span>
                <span><strong>Due Date:</strong> {{ $assignment->due_date ? $assignment->due_date->format('M d, Y g:i A') : 'No due date' }}</span>
                <span>&bull;</span>
                <span><strong>Class:</strong> {{ $classLoad->grade_level }} — {{ $classLoad->subject->name }}</span>
                <span>&bull;</span>
                <span><strong>Max Points:</strong> {{ $assignment->max_points ?? 100 }}</span>
            </div>
        </div>

        {{-- Statistics counter pills --}}
        @php
            $totalCount = $students->count();
            $doneCount = 0;
            $missingCount = 0;
            $assignedCount = 0;
            $gradedCount = 0;
            $submittedCount = 0;

            foreach($students as $s) {
                $sub = $submissions->get($s->id);
                if ($sub) {
                    if ($sub->status === 'graded') $gradedCount++;
                    elseif (in_array($sub->status, ['done'])) $doneCount++;
                    elseif (in_array($sub->status, ['submitted', 'late'])) $submittedCount++;
                    elseif ($sub->status === 'missing') $missingCount++;
                    else {
                        if ($assignment->isPastDue()) $missingCount++;
                        else $assignedCount++;
                    }
                } else {
                    if ($assignment->isPastDue()) $missingCount++;
                    else $assignedCount++;
                }
            }
        @endphp

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <div class="stat-pill-box">
                <div class="stat-pill-num">{{ $totalCount }}</div>
                <div class="stat-pill-lbl">Enrolled</div>
            </div>
            <div class="stat-pill-box">
                <div class="stat-pill-num" style="color:#93c5fd;">{{ $submittedCount }}</div>
                <div class="stat-pill-lbl">Submitted</div>
            </div>
            <div class="stat-pill-box">
                <div class="stat-pill-num" style="color:#86efac;">{{ $gradedCount }}</div>
                <div class="stat-pill-lbl">Graded</div>
            </div>
            <div class="stat-pill-box">
                <div class="stat-pill-num" style="color:#ffffff;">{{ $doneCount }}</div>
                <div class="stat-pill-lbl">Done</div>
            </div>
            <div class="stat-pill-box">
                <div class="stat-pill-num" style="color:#fecdd3;">{{ $missingCount }}</div>
                <div class="stat-pill-lbl">Missing</div>
            </div>
            <div class="stat-pill-box">
                <div class="stat-pill-num" style="color:#ffde1b;">{{ $assignedCount }}</div>
                <div class="stat-pill-lbl">Assigned</div>
            </div>
        </div>
    </div>

    {{-- Status Roster Table --}}
    <div class="roster-card">
        <form id="batchStatusForm" method="POST" action="{{ route('teacher.assignments.batchStatus', $assignment) }}">
            @csrf
            <div class="roster-toolbar">
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <label style="display:flex; align-items:center; gap:6px; font-weight:800; font-size:0.8rem; color:#07095a; cursor:pointer;">
                        <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll(this)"> Select All
                    </label>
                    <span style="color:#94a3b8; font-size:0.78rem;">| Batch Actions:</span>
                    <button type="submit" name="status" value="done" class="btn-status-done" style="font-size:0.74rem; padding:6px 14px;">
                        <i data-lucide="check" style="width:13px;height:13px;color:#ffde1b;"></i> Mark Selected Done
                    </button>
                    <button type="submit" name="status" value="missing" class="btn-status-missing" style="font-size:0.74rem; padding:6px 14px;">
                        <i data-lucide="x" style="width:13px;height:13px;"></i> Mark Selected Missing
                    </button>
                </div>

                <div style="font-size:0.8rem; color:#64748b;">
                    Showing <strong>{{ $students->count() }}</strong> enrolled students in {{ $classLoad->grade_level }}
                </div>
            </div>

            <div class="desktop-table-view">
                <table class="roster-table">
                    <thead>
                        <tr>
                            <th style="width:36px;"></th>
                            <th>Student Details</th>
                            <th>Status</th>
                            <th>Submission & Files</th>
                            <th>Score & Grade</th>
                            <th>Dates & Timestamps</th>
                            <th style="text-align:right;">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            @php
                                $sub = $submissions->get($student->id);
                                $isPastDue = $assignment->isPastDue();

                                if ($sub) {
                                    if ($sub->status === 'graded') {
                                        $badgeClass = 'badge-graded';
                                        $badgeText = 'Graded';
                                        $badgeIcon = 'award';
                                    } elseif (in_array($sub->status, ['submitted', 'late'])) {
                                        $badgeClass = $sub->status === 'late' ? 'badge-late' : 'badge-submitted';
                                        $badgeText = $sub->status === 'late' ? 'Late' : 'Submitted';
                                        $badgeIcon = $sub->status === 'late' ? 'clock' : 'send';
                                    } elseif (in_array($sub->status, ['done'])) {
                                        $badgeClass = 'badge-done';
                                        $badgeText = 'Done / Accomplished';
                                        $badgeIcon = 'check-circle';
                                    } elseif ($sub->status === 'missing') {
                                        $badgeClass = 'badge-missing';
                                        $badgeText = 'Missing';
                                        $badgeIcon = 'alert-circle';
                                    } else {
                                        if ($isPastDue) {
                                            $badgeClass = 'badge-missing';
                                            $badgeText = 'Missing (Overdue)';
                                            $badgeIcon = 'alert-circle';
                                        } else {
                                            $badgeClass = 'badge-assigned';
                                            $badgeText = 'Assigned';
                                            $badgeIcon = 'clock';
                                        }
                                    }
                                } else {
                                    if ($isPastDue) {
                                        $badgeClass = 'badge-missing';
                                        $badgeText = 'Missing (Overdue)';
                                        $badgeIcon = 'alert-circle';
                                    } else {
                                        $badgeClass = 'badge-assigned';
                                        $badgeText = 'Assigned';
                                        $badgeIcon = 'clock';
                                    }
                                }
                            @endphp
                            <tr>
                                <td>
                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-checkbox">
                                </td>

                                {{-- Student Info --}}
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div class="student-avatar-circle">
                                            @if($student->avatar_url)
                                                <img src="{{ $student->avatar_url }}" alt="{{ $student->display_name }}">
                                            @else
                                                {{ $student->initials }}
                                            @endif
                                        </div>
                                        <div>
                                            <div style="font-weight:800; font-size:0.88rem; color:#0f172a;">
                                                {{ $student->display_name }}
                                            </div>
                                            <div style="font-size:0.74rem; color:#64748b;">
                                                LRN: {{ $student->lrn }}@if($student->student_number) &bull; ID: {{ $student->student_number }}@endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Status Badge --}}
                                <td>
                                    <span class="status-badge-lg {{ $badgeClass }}">
                                        <i data-lucide="{{ $badgeIcon }}" style="width:12px;height:12px;"></i> {{ $badgeText }}
                                    </span>
                                </td>

                                {{-- Submission & Files --}}
                                <td>
                                    @if($sub && $sub->has_file)
                                        @php
                                            $fileIconClass = $sub->is_pdf ? 'pdf' : ($sub->is_doc ? 'doc' : ($sub->is_image ? 'img' : 'default'));
                                            $fileIconName = $sub->is_pdf ? 'file-text' : ($sub->is_doc ? 'file-type' : ($sub->is_image ? 'image' : 'file'));
                                        @endphp
                                        <a href="{{ $sub->file_url }}" target="_blank" class="file-chip" title="Open / Download: {{ $sub->file_name }}">
                                            <div class="file-chip-icon {{ $fileIconClass }}">
                                                <i data-lucide="{{ $fileIconName }}" style="width:14px;height:14px;"></i>
                                            </div>
                                            <div>
                                                <div class="file-chip-name">{{ $sub->file_name }}</div>
                                                <div class="file-chip-size">{{ strtoupper($sub->file_extension) }} &bull; {{ $sub->formatted_file_size }}</div>
                                            </div>
                                        </a>
                                        @if($sub->submission_text)
                                            <div class="student-notes-snippet" title="{{ $sub->submission_text }}">
                                                <i data-lucide="message-square" style="width:10px;height:10px;display:inline;vertical-align:middle;"></i>
                                                "{{ Str::limit($sub->submission_text, 40) }}"
                                            </div>
                                        @endif
                                    @elseif($sub && $sub->submission_text)
                                        <div style="font-size:0.76rem; color:#64748b;">
                                            <i data-lucide="message-square" style="width:12px;height:12px;display:inline;vertical-align:middle;"></i>
                                            Text only: "{{ Str::limit($sub->submission_text, 40) }}"
                                        </div>
                                    @else
                                        <span style="font-size:0.76rem; color:#cbd5e1; font-style:italic;">No file attached</span>
                                    @endif
                                </td>

                                {{-- Score & Grade --}}
                                <td>
                                    @if($sub && $sub->status === 'graded' && $sub->grade !== null)
                                        <div class="grade-display">
                                            {{ number_format($sub->grade, 0) }}<span class="grade-display-max">/ {{ $assignment->max_points ?? 100 }}</span>
                                        </div>
                                        @if($sub->feedback)
                                            <div style="font-size:0.7rem; color:#64748b; margin-top:2px; max-width:160px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $sub->feedback }}">
                                                <i data-lucide="message-circle" style="width:10px;height:10px;display:inline;vertical-align:middle;"></i>
                                                {{ Str::limit($sub->feedback, 30) }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="grade-ungraded">Ungraded</span>
                                    @endif
                                </td>

                                {{-- Dates & Timestamps --}}
                                <td>
                                    <div style="font-size:0.74rem; color:#64748b; display:flex; flex-direction:column; gap:2px;">
                                        @if($sub && $sub->submitted_at)
                                            <div><strong style="color:#07095a;">Submitted:</strong> {{ $sub->submitted_at->format('M d, Y g:i A') }}</div>
                                        @endif
                                        @if($sub && $sub->status_updated_at)
                                            <div><strong style="color:#07095a;">Marked:</strong> {{ $sub->status_updated_at->format('M d, Y g:i A') }}</div>
                                        @endif
                                        <div><strong>Due:</strong> {{ $assignment->due_date ? $assignment->due_date->format('M d, Y g:i A') : 'N/A' }}</div>
                                    </div>
                                </td>

                                {{-- Action Buttons --}}
                                <td style="text-align:right;">
                                    <div style="display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap; justify-content:flex-end;">
                                        {{-- Grade Button --}}
                                        <button type="button" class="btn-grade" onclick="openGradeModal({{ $student->id }}, '{{ addslashes($student->display_name) }}', {{ $sub && $sub->grade !== null ? $sub->grade : 'null' }}, '{{ $sub ? addslashes($sub->feedback ?? '') : '' }}')" title="Grade this student">
                                            <i data-lucide="award" style="width:13px;height:13px;"></i> Grade
                                        </button>

                                        {{-- Mark as Done --}}
                                        <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                                            <input type="hidden" name="status" value="done">
                                            <button type="submit" class="btn-status-done" title="Mark this student as Done" style="padding:6px 10px; font-size:0.72rem;">
                                                <i data-lucide="check" style="width:12px;height:12px;color:#ffde1b;"></i> Done
                                            </button>
                                        </form>

                                        {{-- Mark as Missing --}}
                                        <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                                            <input type="hidden" name="status" value="missing">
                                            <button type="submit" class="btn-status-missing" title="Mark this student as Missing" style="padding:6px 10px; font-size:0.72rem;">
                                                <i data-lucide="x" style="width:12px;height:12px;"></i> Missing
                                            </button>
                                        </form>

                                        {{-- Reset button if marked --}}
                                        @if($sub)
                                            <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline;" onsubmit="return confirm('Reset status for {{ addslashes($student->full_name) }}?');">
                                                @csrf
                                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                <input type="hidden" name="status" value="reset">
                                                <button type="submit" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;" title="Reset / Clear status">
                                                    <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center; padding:36px; color:#64748b;">
                                    No students found enrolled in this grade level.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards View --}}
            <div class="mobile-cards-view" style="padding: 12px;">
                @forelse($students as $student)
                    @php
                        $sub = $submissions->get($student->id);
                        $isPastDue = $assignment->isPastDue();

                        if ($sub) {
                            if ($sub->status === 'graded') {
                                $badgeClass = 'badge-graded';
                                $badgeText = 'Graded';
                                $badgeIcon = 'award';
                            } elseif (in_array($sub->status, ['submitted', 'late'])) {
                                $badgeClass = $sub->status === 'late' ? 'badge-late' : 'badge-submitted';
                                $badgeText = $sub->status === 'late' ? 'Late' : 'Submitted';
                                $badgeIcon = $sub->status === 'late' ? 'clock' : 'send';
                            } elseif (in_array($sub->status, ['done'])) {
                                $badgeClass = 'badge-done';
                                $badgeText = 'Done / Accomplished';
                                $badgeIcon = 'check-circle';
                            } elseif ($sub->status === 'missing') {
                                $badgeClass = 'badge-missing';
                                $badgeText = 'Missing';
                                $badgeIcon = 'alert-circle';
                            } else {
                                if ($isPastDue) {
                                    $badgeClass = 'badge-missing';
                                    $badgeText = 'Missing (Overdue)';
                                    $badgeIcon = 'alert-circle';
                                } else {
                                    $badgeClass = 'badge-assigned';
                                    $badgeText = 'Assigned';
                                    $badgeIcon = 'clock';
                                }
                            }
                        } else {
                            if ($isPastDue) {
                                $badgeClass = 'badge-missing';
                                $badgeText = 'Missing (Overdue)';
                                $badgeIcon = 'alert-circle';
                            } else {
                                $badgeClass = 'badge-assigned';
                                $badgeText = 'Assigned';
                                $badgeIcon = 'clock';
                            }
                        }
                    @endphp
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #07095a;">
                        <div class="portal-card-header" style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:8px;">
                            <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-checkbox" style="width:18px; height:18px; flex-shrink:0;">
                                <div class="student-avatar-circle" style="width:34px; height:34px; font-size:0.75rem; flex-shrink:0;">
                                    @if($student->avatar_url)
                                        <img src="{{ $student->avatar_url }}" alt="{{ $student->display_name }}">
                                    @else
                                        {{ $student->initials }}
                                    @endif
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-weight:800; font-size:0.92rem; color:#0f172a; word-break:break-word;">
                                        {{ $student->display_name }}
                                    </div>
                                    <div style="font-size:0.72rem; color:#64748b;">
                                        LRN: {{ $student->lrn }}
                                    </div>
                                </div>
                            </div>
                            <div style="flex-shrink:0;">
                                <span class="status-badge-lg {{ $badgeClass }}" style="font-size:0.7rem; padding:3px 8px;">
                                    <i data-lucide="{{ $badgeIcon }}" style="width:11px;height:11px;"></i> {{ $badgeText }}
                                </span>
                            </div>
                        </div>

                        {{-- Submission & Grade Row --}}
                        <div style="background:#f8fafc; padding:10px; border-radius:8px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div style="min-width:0; flex:1;">
                                @if($sub && $sub->has_file)
                                    @php
                                        $fileIconClass = $sub->is_pdf ? 'pdf' : ($sub->is_doc ? 'doc' : ($sub->is_image ? 'img' : 'default'));
                                        $fileIconName = $sub->is_pdf ? 'file-text' : ($sub->is_doc ? 'file-type' : ($sub->is_image ? 'image' : 'file'));
                                    @endphp
                                    <a href="{{ $sub->file_url }}" target="_blank" class="file-chip" style="margin:0; max-width:100%;" title="Open: {{ $sub->file_name }}">
                                        <div class="file-chip-icon {{ $fileIconClass }}" style="width:24px; height:24px;">
                                            <i data-lucide="{{ $fileIconName }}" style="width:12px;height:12px;"></i>
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="file-chip-name" style="font-size:0.75rem;">{{ Str::limit($sub->file_name, 22) }}</div>
                                            <div class="file-chip-size">{{ $sub->formatted_file_size }}</div>
                                        </div>
                                    </a>
                                @elseif($sub && $sub->submission_text)
                                    <div style="font-size:0.74rem; color:#64748b; word-break:break-word;">
                                        <i data-lucide="message-square" style="width:11px;height:11px;display:inline;vertical-align:middle;"></i>
                                        "{{ Str::limit($sub->submission_text, 50) }}"
                                    </div>
                                @else
                                    <span style="font-size:0.74rem; color:#cbd5e1; font-style:italic;">No file attached</span>
                                @endif
                            </div>

                            <div style="text-align:right; flex-shrink:0;">
                                @if($sub && $sub->status === 'graded' && $sub->grade !== null)
                                    <div class="grade-display" style="font-size:1.1rem;">
                                        {{ number_format($sub->grade, 0) }}<span class="grade-display-max" style="font-size:0.75rem;">/ {{ $assignment->max_points ?? 100 }}</span>
                                    </div>
                                @else
                                    <span class="grade-ungraded" style="font-size:0.75rem;">Ungraded</span>
                                @endif
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="portal-card-actions" style="display:flex; gap:6px; justify-content:flex-end; align-items:center; border-top:1px dashed #e2e8f0; padding-top:8px; flex-wrap:wrap;">
                            <button type="button" class="btn-grade" style="padding:6px 10px; font-size:0.74rem;" onclick="openGradeModal({{ $student->id }}, '{{ addslashes($student->display_name) }}', {{ $sub && $sub->grade !== null ? $sub->grade : 'null' }}, '{{ $sub ? addslashes($sub->feedback ?? '') : '' }}')" title="Grade this student">
                                <i data-lucide="award" style="width:12px;height:12px;"></i> Grade
                            </button>

                            <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline; margin:0;">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                <input type="hidden" name="status" value="done">
                                <button type="submit" class="btn-status-done" title="Mark as Done" style="padding:6px 10px; font-size:0.72rem;">
                                    <i data-lucide="check" style="width:12px;height:12px;color:#ffde1b;"></i> Done
                                </button>
                            </form>

                            <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline; margin:0;">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                <input type="hidden" name="status" value="missing">
                                <button type="submit" class="btn-status-missing" title="Mark as Missing" style="padding:6px 10px; font-size:0.72rem;">
                                    <i data-lucide="x" style="width:12px;height:12px;"></i> Missing
                                </button>
                            </form>

                            @if($sub)
                                <form method="POST" action="{{ route('teacher.assignments.updateStatus', $assignment) }}" style="display:inline; margin:0;" onsubmit="return confirm('Reset status for {{ addslashes($student->full_name) }}?');">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                    <input type="hidden" name="status" value="reset">
                                    <button type="submit" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;" title="Reset / Clear status">
                                        <i data-lucide="rotate-ccw" style="width:13px;height:13px;"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:24px 16px; color:#64748b;">
                        No students found enrolled in this grade level.
                    </div>
                @endforelse
            </div>
        </form>
    </div>
</div>

{{-- ═══════ Grading Modal ═══════ --}}
<div id="gradingModal" class="grading-modal-overlay">
    <div class="grading-modal">
        <div class="grading-modal-header">
            <div>
                <h3 style="margin:0 0 4px 0; font-family:var(--font-heading); font-size:1.15rem; font-weight:800; color:#07095a;">
                    <i data-lucide="award" style="width:18px;height:18px;display:inline;vertical-align:middle;color:#15803d;"></i>
                    Grade Student Work
                </h3>
                <div style="font-size:0.82rem; color:#64748b;">
                    <strong>{{ $assignment->title }}</strong> &mdash; {{ $classLoad->subject->name }}
                </div>
            </div>
            <button type="button" onclick="closeGradeModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px;">
                <i data-lucide="x" style="width:20px;height:20px;"></i>
            </button>
        </div>

        <form id="gradingForm" method="POST" action="{{ route('teacher.assignments.gradeSubmission', $assignment) }}">
            @csrf
            <input type="hidden" name="student_id" id="gradeStudentId" value="">

            <div class="grading-modal-body">
                {{-- Student Name --}}
                <div style="display:flex; align-items:center; gap:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px;">
                    <div style="width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#07095a,#2563eb); color:white; display:flex; align-items:center; justify-content:center; font-size:0.72rem; font-weight:800; flex-shrink:0;">
                        <i data-lucide="user" style="width:16px;height:16px;"></i>
                    </div>
                    <div>
                        <div style="font-weight:800; font-size:0.9rem; color:#0f172a;" id="gradeStudentName">Student Name</div>
                        <div style="font-size:0.74rem; color:#64748b;">Grading for {{ $assignment->title }}</div>
                    </div>
                </div>

                {{-- Score Input --}}
                <div class="grading-input-group">
                    <label>Score / Points</label>
                    <div class="grading-score-input">
                        <input type="number" name="grade" id="gradeScoreInput" min="0" max="{{ $assignment->max_points ?? 100 }}" step="0.5" placeholder="0" required>
                        <span class="grading-score-max">/ {{ $assignment->max_points ?? 100 }} points</span>
                    </div>
                </div>

                {{-- Feedback --}}
                <div class="grading-input-group">
                    <label>Teacher Feedback / Remarks (Optional)</label>
                    <textarea name="feedback" id="gradeFeedbackInput" class="grading-feedback-textarea" placeholder="Write qualitative feedback for the student..."></textarea>
                </div>

                {{-- Save Button --}}
                <button type="submit" class="grading-save-btn">
                    <i data-lucide="save" style="width:16px;height:16px;"></i>
                    Save Grade & Feedback
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleSelectAll(master) {
        document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = master.checked);
    }

    function openGradeModal(studentId, studentName, currentGrade, currentFeedback) {
        document.getElementById('gradeStudentId').value = studentId;
        document.getElementById('gradeStudentName').textContent = studentName;
        document.getElementById('gradeScoreInput').value = currentGrade !== null && currentGrade !== 'null' ? currentGrade : '';
        document.getElementById('gradeFeedbackInput').value = currentFeedback || '';
        document.getElementById('gradingModal').classList.add('active');
    }

    function closeGradeModal() {
        document.getElementById('gradingModal').classList.remove('active');
    }

    // Close modal on overlay click
    document.addEventListener('click', function(e) {
        if (e.target.id === 'gradingModal') {
            closeGradeModal();
        }
    });
</script>
@endsection
