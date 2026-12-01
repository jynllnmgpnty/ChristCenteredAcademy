@extends('layouts.dashboard')

@section('title', 'Edit Classwork')
@section('page_title', 'Edit Classwork')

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

    .gc-form-container {
        max-width: 820px;
        margin: 0 auto;
    }

    .form-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-top: 5px solid #07095a;
        border-radius: 18px;
        padding: 32px 30px;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.04);
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 0.78rem;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 7px;
        letter-spacing: 0.04em;
    }

    .form-control {
        width: 100%;
        padding: 11px 15px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.88rem;
        outline: none;
        background: white;
        color: #0f172a;
        font-family: inherit;
        transition: all 0.2s ease;
    }

    .form-control:focus {
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    .type-selector-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 22px;
    }

    .type-selector-card {
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 12px;
        transition: all 0.2s ease;
        background: white;
    }

    .type-selector-card:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
    }

    .type-selector-card input[type="radio"] {
        display: none;
    }

    .type-selector-card.selected {
        border-color: #07095a;
        background: rgba(7, 9, 90, 0.04);
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.06);
    }

    .type-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .form-row-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 18px;
    }

    @media (max-width: 680px) {
        .type-selector-grid {
            grid-template-columns: 1fr;
        }
        .form-row-2 {
            grid-template-columns: 1fr;
            gap: 14px;
        }
    }
</style>

<div class="gc-form-container">
    <a href="{{ route('teacher.assignments.index', ['class_id' => $assignment->subject_assignment_id]) }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Classroom
    </a>

    <div class="dashboard-toolbar" style="margin-bottom: 20px;">
        <h2 style="margin:0; font-family:var(--font-heading); color:#07095a; font-size:1.55rem; font-weight:800;">
            Edit Classwork
        </h2>
        <p style="margin:4px 0 0; color:#64748b; font-size:0.86rem;">
            Update assignment instructions, due dates, or reference handouts for {{ $assignment->subjectAssignment->subject->name ?? 'the subject' }}.
        </p>
    </div>

    @if($errors->any())
        <div style="background:#fff1f2; border:1px solid #fecdd3; color:#cf0707; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-size:0.85rem;">
            <h5 style="margin:0 0 6px; font-weight:800;">Please correct the following errors:</h5>
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-card">
        <form method="POST" action="{{ route('teacher.assignments.update', $assignment) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Select Type --}}
            <div class="form-group">
                <label>Classwork Type</label>
                <div class="type-selector-grid">
                    <label class="type-selector-card {{ old('type', $assignment->type ?? 'assignment') === 'assignment' ? 'selected' : '' }}" onclick="selectType(this)">
                        <input type="radio" name="type" value="assignment" {{ old('type', $assignment->type ?? 'assignment') === 'assignment' ? 'checked' : '' }}>
                        <div class="type-icon" style="background:rgba(7, 9, 90, 0.08); color:#07095a;">
                            <i data-lucide="clipboard-list" style="width:20px;height:20px;"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-size:0.88rem; color:#07095a;">Assignment</div>
                            <div style="font-size:0.74rem; color:#64748b;">Homework or project</div>
                        </div>
                    </label>

                    <label class="type-selector-card {{ old('type', $assignment->type ?? 'assignment') === 'activity' ? 'selected' : '' }}" onclick="selectType(this)">
                        <input type="radio" name="type" value="activity" {{ old('type', $assignment->type ?? 'assignment') === 'activity' ? 'checked' : '' }}>
                        <div class="type-icon" style="background:#fffbeb; color:#b45309;">
                            <i data-lucide="check-square" style="width:20px;height:20px;"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-size:0.88rem; color:#07095a;">Activity</div>
                            <div style="font-size:0.74rem; color:#64748b;">Seatwork or quiz</div>
                        </div>
                    </label>

                    <label class="type-selector-card {{ old('type', $assignment->type ?? 'assignment') === 'announcement' ? 'selected' : '' }}" onclick="selectType(this)">
                        <input type="radio" name="type" value="announcement" {{ old('type', $assignment->type ?? 'assignment') === 'announcement' ? 'checked' : '' }}>
                        <div class="type-icon" style="background:#fff1f2; color:#cf0707;">
                            <i data-lucide="megaphone" style="width:20px;height:20px;"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-size:0.88rem; color:#07095a;">Announcement</div>
                            <div style="font-size:0.74rem; color:#64748b;">Material or notice</div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Class selection & Quarter --}}
            <div class="form-row-2">
                <div class="form-group">
                    <label for="subject_assignment_id">Target Class / Subject *</label>
                    <select name="subject_assignment_id" id="subject_assignment_id" class="form-control" required style="font-weight:700;">
                        @foreach($classLoads as $load)
                            <option value="{{ $load->id }}" {{ old('subject_assignment_id', $assignment->subject_assignment_id) == $load->id ? 'selected' : '' }}>
                                {{ $load->grade_level }} — {{ $load->subject->name }} ({{ $load->subject->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="quarter">Grading Term *</label>
                    <select name="quarter" id="quarter" class="form-control" required style="font-weight:700;">
                        <option value="1" {{ old('quarter', $assignment->quarter) == 1 ? 'selected' : '' }}>1st Term</option>
                        <option value="2" {{ old('quarter', $assignment->quarter) == 2 ? 'selected' : '' }}>2nd Term</option>
                        <option value="3" {{ old('quarter', $assignment->quarter) == 3 ? 'selected' : '' }}>3rd Term</option>
                    </select>
                </div>
            </div>

            {{-- Title & Topic --}}
            <div class="form-row-2">
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" name="title" id="title" class="form-control" required placeholder="e.g. Chapter 3 Fractions Problem Set" value="{{ old('title', $assignment->title) }}">
                </div>
                <div class="form-group">
                    <label for="topic">Topic / Unit (Optional)</label>
                    <input type="text" name="topic" id="topic" class="form-control" placeholder="e.g. Module 2: Fractions & Decimals" value="{{ old('topic', $assignment->topic) }}">
                </div>
            </div>

            {{-- Detailed Instructions --}}
            <div class="form-group">
                <label for="instructions">Instructions & Guidelines (Optional)</label>
                <textarea name="instructions" id="instructions" rows="5" class="form-control" placeholder="Provide instructions for students...">{{ old('instructions', $assignment->instructions) }}</textarea>
            </div>

            {{-- Due date & Attachment --}}
            <input type="hidden" name="max_points" value="100">
            <div class="form-row-2">
                <div class="form-group">
                    <label for="due_date">Due Date & Time *</label>
                    <input type="datetime-local" name="due_date" id="due_date" class="form-control" required value="{{ old('due_date', $assignment->due_date ? $assignment->due_date->format('Y-m-d\TH:i') : '') }}">
                </div>

                <div class="form-group">
                    <label for="attachment">Update Handout / Attachment (Optional)</label>
                    <input type="file" name="attachment" id="attachment" class="form-control" style="font-size:0.82rem; padding:9px 12px;">
                    @if($assignment->attachment_name)
                        <div style="font-size:0.75rem; color:#64748b; margin-top:5px;">
                            Current file: <strong>{{ $assignment->attachment_name }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid #e2e8f0;">
                <a href="{{ route('teacher.assignments.index', ['class_id' => $assignment->subject_assignment_id]) }}" class="btn" style="padding:10px 22px; background:#f1f5f9; color:#64748b; border-radius:10px; font-weight:700; font-size:0.86rem; text-decoration:none; border:1px solid #e2e8f0;">Cancel</a>
                <button type="submit" class="btn btn-navy" style="padding:10px 28px; border-radius:10px; font-weight:800; font-size:0.88rem; background:linear-gradient(135deg, #07095a, #143a91); color:white; border:none; display:inline-flex; align-items:center; gap:8px; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15); cursor:pointer;">
                    <i data-lucide="check" style="width:16px;height:16px;"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function selectType(card) {
        document.querySelectorAll('.type-selector-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
    }
</script>
@endsection
