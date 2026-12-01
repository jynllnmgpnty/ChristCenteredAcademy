@extends('layouts.dashboard')

@section('title', $selectedSubjectLoad ? $selectedSubjectLoad->subject->name . ' - Classroom' : 'My Classes & Reminders')
@section('page_title', $selectedSubjectLoad ? $selectedSubjectLoad->subject->name : 'My Classes & Reminders')

@section('content')
<style>

    /* Inside Classroom View */
    .classroom-hero {
        border-radius: 16px;
        padding: 32px 30px;
        color: white;
        margin-bottom: 24px;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.14);
        position: relative;
        overflow: hidden;
    }

    .classroom-hero-title {
        font-family: var(--font-heading);
        font-size: 1.9rem;
        font-weight: 800;
        color: white;
        margin: 0 0 6px 0;
        letter-spacing: -0.01em;
    }

    .classroom-hero-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 0.88rem;
        color: rgba(255, 255, 255, 0.92);
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .teacher-hero-card {
        display: flex;
        align-items: center;
        gap: 12px;
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(10px);
        padding: 8px 18px;
        border-radius: 30px;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }

    /* Task Item in Classroom Stream */
    .student-task-item {
        background: #ffffff;
        border: 1px solid var(--portal-line);
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 14px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .student-task-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.08);
        transform: translateY(-2px);
    }

    .task-icon {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .task-icon-assignment { background: #eff6ff; color: #1d4ed8; }
    .task-icon-activity   { background: #fef2f2; color: #cf0707; }
    .task-icon-announcement { background: #fef9c3; color: #b45309; }

    .task-title {
        font-family: var(--font-heading);
        font-size: 1rem;
        font-weight: 800;
        color: var(--portal-navy-dark);
        margin: 0 0 4px 0;
    }

    .task-meta {
        font-size: 0.78rem;
        color: var(--portal-muted);
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    /* Status Pills */
    .status-pill {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 5px 14px;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .status-done      { background: #eff6ff; color: #07095a; border: 1.5px solid #bfdbfe; }
    .status-missing   { background: #fef2f2; color: #cf0707; border: 1.5px solid #fecaca; }
    .status-assigned  { background: #fef9c3; color: #b45309; border: 1.5px solid #fde047; }

    /* Filter Pills */
    .filter-pills {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 20px;
    }

    .filter-pill {
        padding: 7px 18px;
        border-radius: 24px;
        font-size: 0.78rem;
        font-weight: 800;
        text-decoration: none;
        color: var(--portal-muted);
        background: #ffffff;
        border: 1px solid var(--portal-line);
        transition: all 0.15s ease;
    }

    .filter-pill:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    .filter-pill.active {
        background: var(--portal-navy);
        color: white;
        border-color: var(--portal-navy);
    }

    /* Modal / Details Drawer */
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
        backdrop-filter: blur(4px);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-overlay.active {
        display: flex;
    }

    .modal-container {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 740px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
        display: flex;
        flex-direction: column;
    }

    .modal-header {
        padding: 24px 28px;
        border-bottom: 1px solid var(--portal-line);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        background: #fafbfd;
    }

    .modal-body {
        padding: 28px;
        display: flex;
        flex-direction: column;
        gap: 22px;
    }

    .status-banner-box {
        border-radius: 12px;
        padding: 18px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .status-banner-done {
        background: #eff6ff;
        border: 1.5px solid #bfdbfe;
        color: #07095a;
    }

    .status-banner-missing {
        background: #fef2f2;
        border: 1.5px solid #fecaca;
        color: #991b1b;
    }

    .status-banner-assigned {
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        color: var(--portal-navy-dark);
    }

    /* Your Work Section — Google Classroom Style */
    .your-work-section {
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        padding: 22px;
    }

    .your-work-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    .your-work-title {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--portal-navy-dark);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .upload-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 28px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.25s ease;
        background: #ffffff;
        position: relative;
    }

    .upload-dropzone:hover,
    .upload-dropzone.dragover {
        border-color: var(--portal-navy);
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    .upload-dropzone.has-error {
        border-color: #dc2626 !important;
        background: #fef2f2 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
        animation: shakeDropzone 0.4s ease-in-out;
    }

    @keyframes shakeDropzone {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-6px); }
        40%, 80% { transform: translateX(6px); }
    }

    .turnin-error-alert {
        background: #fef2f2;
        border: 1.5px solid #fecaca;
        border-radius: 10px;
        padding: 10px 14px;
        margin-bottom: 12px;
        color: #991b1b;
        font-size: 0.82rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .upload-dropzone-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #07095a, #2563eb);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
    }

    .upload-dropzone-text {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--portal-navy-dark);
        margin-bottom: 4px;
    }

    .upload-dropzone-hint {
        font-size: 0.74rem;
        color: var(--portal-muted);
    }

    .file-preview-card {
        display: flex;
        align-items: center;
        gap: 14px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        margin-top: 12px;
    }

    .file-preview-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .file-preview-icon.pdf { background: #fef2f2; color: #dc2626; }
    .file-preview-icon.doc { background: #eff6ff; color: #2563eb; }
    .file-preview-icon.img { background: #f0fdf4; color: #16a34a; }
    .file-preview-icon.default { background: #f1f5f9; color: #64748b; }

    .file-preview-info {
        flex: 1;
        min-width: 0;
    }

    .file-preview-name {
        font-weight: 800;
        font-size: 0.84rem;
        color: var(--portal-navy-dark);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .file-preview-meta {
        font-size: 0.72rem;
        color: var(--portal-muted);
    }

    .file-remove-btn {
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        border-radius: 6px;
        transition: all 0.15s;
    }

    .file-remove-btn:hover {
        background: #fef2f2;
        color: #dc2626;
    }

    .submit-work-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 12px 20px;
        border: none;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-top: 14px;
    }

    .submit-work-btn.primary {
        background: linear-gradient(135deg, #07095a, #1e40af);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    .submit-work-btn.primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.3);
    }

    .submit-work-btn.danger {
        background: #ffffff;
        color: #dc2626;
        border: 1.5px solid #fecaca;
    }

    .submit-work-btn.danger:hover {
        background: #fef2f2;
    }

    .submitted-file-card {
        display: flex;
        align-items: center;
        gap: 14px;
        background: #ffffff;
        border: 1.5px solid #bfdbfe;
        border-radius: 10px;
        padding: 14px 16px;
        text-decoration: none;
        transition: all 0.15s;
    }

    .submitted-file-card:hover {
        border-color: var(--portal-navy);
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.08);
    }

    .grade-result-box {
        background: linear-gradient(135deg, #f0fdf4, #dcfce7);
        border: 1.5px solid #86efac;
        border-radius: 12px;
        padding: 18px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .grade-score {
        font-family: var(--font-heading);
        font-size: 1.6rem;
        font-weight: 900;
        color: #15803d;
        line-height: 1;
    }

    .grade-score-max {
        font-size: 0.88rem;
        font-weight: 700;
        color: #166534;
    }

    .feedback-box {
        background: #fefce8;
        border: 1.5px solid #fde047;
        border-radius: 10px;
        padding: 14px 18px;
        font-size: 0.86rem;
        line-height: 1.6;
        color: #713f12;
    }

    .submission-notes-input {
        width: 100%;
        min-height: 60px;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.84rem;
        font-family: inherit;
        resize: vertical;
        margin-top: 10px;
        transition: border-color 0.2s;
    }

    .submission-notes-input:focus {
        outline: none;
        border-color: var(--portal-navy);
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    /* Modernized Google Classroom Design System */
    .classroom-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
        gap: 26px;
        margin-top: 16px;
    }

    .classroom-card {
        background: #ffffff;
        border: 1px solid var(--portal-line);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 4px 20px -2px rgba(7, 9, 90, 0.05), 0 2px 6px -1px rgba(7, 9, 90, 0.02);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.28s ease, border-color 0.28s ease;
        position: relative;
        text-decoration: none;
    }

    .classroom-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 22px 36px -8px rgba(7, 9, 90, 0.13), 0 4px 12px -2px rgba(7, 9, 90, 0.04);
        border-color: #cbd5e1;
    }

    .classroom-banner {
        padding: 24px 22px 22px;
        color: white;
        position: relative;
        min-height: 142px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background-size: cover;
        background-position: center;
    }

    /* Subtle geometric mesh pattern overlay */
    .classroom-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(255, 255, 255, 0.18) 1.5px, transparent 1.5px);
        background-size: 16px 16px;
        opacity: 0.65;
        pointer-events: none;
    }

    .classroom-banner::after {
        content: '';
        position: absolute;
        right: -10px;
        bottom: -15px;
        width: 110px;
        height: 110px;
        background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .classroom-tags-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
        position: relative;
        z-index: 2;
    }

    .classroom-grade-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
    }

    .classroom-code-tag {
        font-size: 0.72rem;
        font-weight: 700;
        background: rgba(0, 0, 0, 0.18);
        backdrop-filter: blur(6px);
        color: rgba(255, 255, 255, 0.95);
        padding: 3px 10px;
        border-radius: 12px;
        letter-spacing: 0.04em;
    }

    .classroom-title {
        font-family: var(--font-heading);
        font-size: 1.28rem;
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 2px 0;
        line-height: 1.3;
        letter-spacing: -0.01em;
        text-shadow: 0 1px 3px rgba(0,0,0,0.18);
        position: relative;
        z-index: 2;
    }

    .classroom-subtitle {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 600;
        letter-spacing: 0.02em;
        position: relative;
        z-index: 2;
    }

    /* Floating Teacher Profile Avatar */
    .teacher-avatar-float {
        position: absolute;
        right: 22px;
        bottom: -28px;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        border: 3.5px solid #ffffff;
        background: linear-gradient(135deg, #07095a, #2563eb);
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.05rem;
        overflow: visible;
        z-index: 3;
    }

    .teacher-avatar-float img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .verified-dot {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #07095a;
        color: #ffde1b;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
    }

    .classroom-body {
        padding: 32px 22px 20px;
        background: #ffffff;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .teacher-info-box {
        margin-bottom: 16px;
    }

    .teacher-name-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 2px;
    }

    .teacher-name-label {
        font-size: 0.92rem;
        color: var(--portal-navy-dark);
        font-weight: 800;
        line-height: 1.3;
    }

    .teacher-email-sub {
        font-size: 0.76rem;
        color: var(--portal-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .classroom-badges-row {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .metric-badge {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 5px 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .badge-acc { background: #eff6ff; color: #07095a; border: 1px solid #bfdbfe; }
    .badge-mis { background: #fef2f2; color: #cf0707; border: 1px solid #fecaca; }
    .badge-tot { background: #fef9c3; color: #b45309; border: 1px solid #fde047; }

    .classroom-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid var(--portal-line);
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--portal-navy);
        transition: color 0.15s;
    }

    .classroom-card:hover .classroom-footer {
        color: #2563eb;
    }

    .classroom-footer i {
        transition: transform 0.2s ease;
    }

    .classroom-card:hover .classroom-footer i {
        transform: translateX(4px);
    }
</style>

@if(!$selectedSubjectLoad)
    {{-- ======================================================== --}}
    {{-- MAIN DASHBOARD: REGISTERED SUBJECT CARDS GRID           --}}
    {{-- ======================================================== --}}
    <div style="margin-bottom: 14px;">
        <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <div class="dashboard-toolbar" style="margin-bottom: 22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <h2 style="margin:0; font-family:var(--font-heading); color:var(--portal-navy-dark); font-size:1.55rem; font-weight:800; letter-spacing:-0.01em;">
                My Classes & Reminders
            </h2>
            <p style="margin:4px 0 0; color:var(--portal-muted); font-size:0.84rem;">
                Official enrolled subjects for <strong>{{ $student->display_name }}</strong> (LRN: {{ $student->lrn }} &bull; {{ $student->grade_level }}).
            </p>
        </div>
        @if($student->schoolYear)
            <div style="background:rgba(7, 9, 90, 0.05); border:1px solid rgba(7, 9, 90, 0.12); padding:7px 16px; border-radius:30px; font-size:0.78rem; font-weight:700; color:var(--portal-navy); display:flex; align-items:center; gap:8px;">
                <i data-lucide="graduation-cap" style="width:15px;height:15px;"></i>
                <span>S.Y. {{ $student->schoolYear->name }} &bull; {{ $student->grade_level }}</span>
            </div>
        @endif
    </div>

    @if($subjectLoads->isEmpty())
        <div style="background:white; border:1px solid var(--portal-line); border-radius:16px; padding:48px 24px; text-align:center; box-shadow:0 4px 12px rgba(0,0,0,0.02);">
            <div style="width:64px; height:64px; border-radius:50%; background:rgba(7, 9, 90, 0.06); color:var(--portal-navy); display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">
                <i data-lucide="book-open" style="width:28px;height:28px;"></i>
            </div>
            <h3 style="margin:0 0 6px 0; font-family:var(--font-heading); color:var(--portal-navy-dark);">No Classes Enrolled</h3>
            <p style="color:var(--portal-muted); max-width:420px; margin:0 auto; font-size:0.85rem;">No active subjects found for your current grade level.</p>
        </div>
    @else
        <div class="classroom-grid">
            @foreach($subjectLoads as $load)
                <a href="{{ route('student.assignments.index', ['subject_load_id' => $load->id]) }}" class="classroom-card">
                    {{-- Header Banner with Gradient & Floating Profile Avatar --}}
                    <div class="classroom-banner" style="background: {{ $load->banner_gradient }};">
                        <div class="classroom-tags-row">
                            <span class="classroom-grade-tag">
                                <i data-lucide="book" style="width:11px;height:11px;"></i> {{ $load->grade_level }}
                            </span>
                            <span class="classroom-code-tag">
                                {{ $load->subject->code }}
                            </span>
                        </div>
                        
                        <div>
                            <div class="classroom-title">{{ $load->subject->name }}</div>
                            @if($load->schoolYear)
                                <div class="classroom-subtitle">
                                    S.Y. {{ $load->schoolYear->name }}
                                </div>
                            @endif
                        </div>

                        {{-- Floating Registered Teacher Profile Avatar --}}
                        <div class="teacher-avatar-float" title="{{ $load->teacher->name ?? 'Instructor' }}">
                            @if($load->teacher && $load->teacher->avatar_url)
                                <img src="{{ $load->teacher->avatar_url }}" alt="{{ $load->teacher->name }}">
                            @else
                                {{ $load->teacher?->initials ?? 'T' }}
                            @endif
                            <span class="verified-dot" title="Registered Faculty"><i data-lucide="check" style="width:10px;height:10px;"></i></span>
                        </div>
                    </div>

                    {{-- Card Body --}}
                    <div class="classroom-body">
                        <div>
                            <div class="teacher-info-box">
                                <div class="teacher-name-row">
                                    <i data-lucide="user-check" style="width:15px;height:15px;color:var(--portal-navy);"></i>
                                    <span class="teacher-name-label">
                                        {{ $load->teacher->name ?? 'Faculty Instructor' }}
                                    </span>
                                </div>
                                <div class="teacher-email-sub">
                                    <i data-lucide="mail" style="width:13px;height:13px;"></i>
                                    <span>{{ $load->teacher->email ?? 'Faculty Member' }}</span>
                                </div>
                            </div>

                            <div class="classroom-badges-row">
                                <span class="metric-badge badge-tot">
                                    <i data-lucide="clipboard-list" style="width:13px;height:13px;"></i> {{ $load->stats['total'] }} Tasks
                                </span>

                                @if($load->stats['missing'] > 0)
                                    <span class="metric-badge badge-mis">
                                        <i data-lucide="alert-circle" style="width:13px;height:13px;"></i> {{ $load->stats['missing'] }} Missing
                                    </span>
                                @endif

                                <span class="metric-badge badge-acc">
                                    <i data-lucide="check" style="width:13px;height:13px;"></i> {{ $load->stats['accomplished'] }} Accomplished
                                </span>
                            </div>
                        </div>

                        <div class="classroom-footer">
                            <span>Open Subject Classroom</span>
                            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

@else
    {{-- ======================================================== --}}
    {{-- SPECIFIC SUBJECT CLASSROOM STREAM (POSTED TASKS)         --}}
    {{-- ======================================================== --}}

    {{-- Top Hero Banner --}}
    <div class="classroom-hero" style="background: {{ $selectedSubjectLoad->banner_gradient ?? 'linear-gradient(135deg, #07095a 0%, #143a91 50%, #2563eb 100%)' }};">
        <div style="margin-bottom:14px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('student.dashboard') }}" class="portal-back-btn" style="background:#ffffff; color:#07095a; border-color:#ffffff;">
                <i data-lucide="arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
            <a href="{{ route('student.assignments.index') }}" style="color:rgba(255,255,255,0.95); text-decoration:none; font-size:0.8rem; font-weight:800; display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.18); padding:7px 16px; border-radius:20px; border:1px solid rgba(255,255,255,0.25);">
                <i data-lucide="grid" style="width:14px;height:14px;"></i> All Subjects
            </a>
        </div>

        <h1 class="classroom-hero-title">{{ $selectedSubjectLoad->subject->name }}</h1>

        <div class="classroom-hero-meta">
            <span><strong>Course Code:</strong> {{ $selectedSubjectLoad->subject->code }}</span>
            <span>&bull;</span>
            <span><strong>Grade:</strong> {{ $selectedSubjectLoad->grade_level }}</span>
            @if($selectedSubjectLoad->schoolYear)
                <span>&bull;</span>
                <span><strong>Academic Year:</strong> S.Y. {{ $selectedSubjectLoad->schoolYear->name }}</span>
            @endif
            <span>&bull;</span>
            <div class="teacher-hero-card">
                <div style="width:30px; height:30px; border-radius:50%; overflow:hidden; background:white; display:flex; align-items:center; justify-content:center; color:var(--portal-navy); font-weight:800; font-size:0.75rem; border:1.5px solid white;">
                    @if($selectedSubjectLoad->teacher && $selectedSubjectLoad->teacher->avatar_url)
                        <img src="{{ $selectedSubjectLoad->teacher->avatar_url }}" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        {{ $selectedSubjectLoad->teacher?->initials ?? 'T' }}
                    @endif
                </div>
                <span><strong>Instructor:</strong> {{ $selectedSubjectLoad->teacher->name }} ({{ $selectedSubjectLoad->teacher->email }})</span>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="filter-pills">
        <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => 0, 'type' => $typeFilter]) }}" class="filter-pill {{ $selectedQuarter == 0 ? 'active' : '' }}">All Terms</a>
        @for($q = 1; $q <= 3; $q++)
            <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => $q, 'type' => $typeFilter]) }}" class="filter-pill {{ $selectedQuarter == $q ? 'active' : '' }}">
                Term {{ $q }}
            </a>
        @endfor

        <span style="color:var(--portal-line); font-size:1.2rem; margin:0 4px;">|</span>

        <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => $selectedQuarter, 'type' => 'all']) }}" class="filter-pill {{ $typeFilter === 'all' ? 'active' : '' }}">All Types</a>
        <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => $selectedQuarter, 'type' => 'assignment']) }}" class="filter-pill {{ $typeFilter === 'assignment' ? 'active' : '' }}">Assignments</a>
        <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => $selectedQuarter, 'type' => 'activity']) }}" class="filter-pill {{ $typeFilter === 'activity' ? 'active' : '' }}">Activities</a>
        <a href="{{ route('student.assignments.index', ['subject_load_id' => $selectedSubjectLoad->id, 'quarter' => $selectedQuarter, 'type' => 'announcement']) }}" class="filter-pill {{ $typeFilter === 'announcement' ? 'active' : '' }}">Announcements</a>
    </div>

    {{-- Stream of Activities / Assignments --}}
    @if($assignments->isEmpty())
        <div style="background:white; border:1px solid var(--portal-line); border-radius:16px; padding:48px 24px; text-align:center; box-shadow:0 4px 12px rgba(0,0,0,0.02);">
            <div style="width:60px; height:60px; border-radius:50%; background:rgba(7, 9, 90, 0.05); color:var(--portal-navy); display:inline-flex; align-items:center; justify-content:center; margin-bottom:14px;">
                <i data-lucide="check-circle" style="width:26px;height:26px;"></i>
            </div>
            <h4 style="margin:0 0 6px 0; font-family:var(--font-heading); color:var(--portal-navy-dark);">No Posted Tasks Found</h4>
            <p style="color:var(--portal-muted); max-width:400px; margin:0 auto; font-size:0.84rem;">There are no activities or reminders posted for this filter.</p>
        </div>
    @else
        @foreach($assignments as $assignment)
            @php
                $iconClass = match($assignment->type) {
                    'activity' => 'task-icon-activity',
                    'announcement' => 'task-icon-announcement',
                    default => 'task-icon-assignment',
                };
                $iconName = match($assignment->type) {
                    'activity' => 'check-square',
                    'announcement' => 'megaphone',
                    default => 'clipboard-list',
                };

                $sub = $assignment->user_submission;
                $effectiveStatus = $assignment->effective_status;
            @endphp
            <div class="student-task-item" onclick="openTaskModal({{ $assignment->id }})">
                <div style="display:flex; align-items:center; gap:16px; flex:1; min-width:280px;">
                    <div class="task-icon {{ $iconClass }}">
                        <i data-lucide="{{ $iconName }}" style="width:22px;height:22px;"></i>
                    </div>

                    <div>
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                            <h4 class="task-title" style="margin:0;">{{ $assignment->title }}</h4>
                            <span style="font-size:0.65rem; font-weight:800; background:#f1f5f9; color:var(--portal-navy-dark); padding:2px 8px; border-radius:10px; text-transform:uppercase;">
                                {{ $assignment->type_label }}
                            </span>
                            @if($assignment->quarter)
                                <span style="font-size:0.65rem; font-weight:800; background:rgba(212,168,67,0.14); color:#92400e; padding:2px 8px; border-radius:10px;">
                                    Term {{ $assignment->quarter }}
                                </span>
                            @endif
                        </div>

                        <div class="task-meta">
                            <span><i data-lucide="clock" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i> Due: <strong>{{ $assignment->due_date ? $assignment->due_date->format('M d, Y g:i A') : 'No due date' }}</strong></span>
                            @if($assignment->attachment_name)
                                <span>&bull;</span>
                                <span style="color:var(--portal-navy);"><i data-lucide="paperclip" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i> Reference Handout</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Status Badge on the right --}}
                <div style="display:flex; align-items:center; gap:12px;">
                    @if($effectiveStatus === 'missing')
                        <span class="status-pill status-missing">
                            <i data-lucide="alert-circle" style="width:13px;height:13px;"></i> Missing
                        </span>
                    @elseif($effectiveStatus === 'accomplished')
                        <span class="status-pill status-done">
                            <i data-lucide="check-circle" style="width:13px;height:13px;"></i> Accomplished
                        </span>
                    @else
                        <span class="status-pill status-assigned">
                            <i data-lucide="clock" style="width:13px;height:13px;"></i> Assigned
                        </span>
                    @endif

                    <div style="color:var(--portal-muted);">
                        <i data-lucide="chevron-right" style="width:18px;height:18px;"></i>
                    </div>
                </div>
            </div>

            {{-- Task Details Modal (Google Classroom Styled - View Only) --}}
            <div id="taskModal-{{ $assignment->id }}" class="modal-overlay">
                <div class="modal-container">
                    <div class="modal-header">
                        <div style="display:flex; align-items:flex-start; gap:14px;">
                            <div class="task-icon {{ $iconClass }}" style="width:42px;height:42px;">
                                <i data-lucide="{{ $iconName }}" style="width:20px;height:20px;"></i>
                            </div>
                            <div>
                                <h3 style="margin:0 0 4px 0; font-family:var(--font-heading); color:var(--portal-navy-dark); font-size:1.3rem; font-weight:800;">
                                    {{ $assignment->title }}
                                </h3>
                                <div style="font-size:0.78rem; color:var(--portal-muted); display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                    <span>Instructor: <strong>{{ $selectedSubjectLoad->teacher->name ?? 'Subject Teacher' }}</strong></span>
                                    <span>&bull;</span>
                                    <span style="color:var(--portal-navy); font-weight:700;">
                                        Due: {{ $assignment->due_date ? $assignment->due_date->format('M d, Y g:i A') : 'No due date' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <button type="button" onclick="closeTaskModal({{ $assignment->id }})" style="background:none; border:none; color:var(--portal-muted); cursor:pointer; padding:6px;">
                            <i data-lucide="x" style="width:22px;height:22px;"></i>
                        </button>
                    </div>

                    <div class="modal-body">
                        {{-- Status Banner Verified by Teacher --}}
                        @if($effectiveStatus === 'accomplished')
                            <div class="status-banner-box status-banner-done">
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <i data-lucide="check-circle-2" style="width:24px;height:24px;color:#15803d;flex-shrink:0;"></i>
                                    <div>
                                        <div style="font-weight:800; font-size:0.92rem; color:#15803d;">Accomplished / Done</div>
                                        <div style="font-size:0.78rem; color:#166534;">
                                            @if($sub && $sub->status_updated_at)
                                                Marked complete by instructor on <strong>{{ $sub->status_updated_at->format('M d, Y g:i A') }}</strong>.
                                            @else
                                                Verified and completed for this class.
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <span class="status-pill status-done" style="font-size:0.7rem; padding:4px 12px;">Completed</span>
                            </div>
                        @elseif($effectiveStatus === 'missing')
                            <div class="status-banner-box status-banner-missing">
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <i data-lucide="alert-triangle" style="width:24px;height:24px;color:#b91c1c;flex-shrink:0;"></i>
                                    <div>
                                        <div style="font-weight:800; font-size:0.92rem; color:#b91c1c;">Missing Activity</div>
                                        <div style="font-size:0.78rem; color:#991b1b;">
                                            @if($sub && $sub->status_updated_at)
                                                Marked as Missing by instructor on <strong>{{ $sub->status_updated_at->format('M d, Y g:i A') }}</strong>.
                                            @else
                                                This activity is overdue since <strong>{{ $assignment->due_date ? $assignment->due_date->format('M d, Y') : '' }}</strong>.
                                            @endif
                                            Please consult your teacher.
                                        </div>
                                    </div>
                                </div>
                                <span class="status-pill status-missing" style="font-size:0.7rem; padding:4px 12px;">Missing</span>
                            </div>
                        @else
                            <div class="status-banner-box status-banner-assigned">
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <i data-lucide="clock" style="width:22px;height:22px;color:var(--portal-navy);flex-shrink:0;"></i>
                                    <div>
                                        <div style="font-weight:800; font-size:0.9rem; color:var(--portal-navy-dark);">Active Academic Task</div>
                                        <div style="font-size:0.78rem; color:var(--portal-muted);">
                                            Due on <strong>{{ $assignment->due_date ? $assignment->due_date->format('M d, Y g:i A') : 'N/A' }}</strong>. Follow the teacher's instructions below.
                                        </div>
                                    </div>
                                </div>
                                <span class="status-pill status-assigned" style="font-size:0.7rem; padding:4px 12px;">Assigned</span>
                            </div>
                        @endif

                        {{-- Instructions Section --}}
                        <div>
                            <div style="font-size:0.75rem; font-weight:800; color:var(--portal-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;">
                                Instructions & Requirements
                            </div>
                            <div style="font-size:0.92rem; line-height:1.65; color:var(--portal-navy-dark); background:#f8fafc; border:1px solid var(--portal-line); border-radius:10px; padding:20px; white-space:pre-wrap;">{{ $assignment->details ?: 'No additional written instructions provided by the teacher.' }}</div>
                        </div>

                        {{-- Handout / Reference Material Download --}}
                        @if($assignment->attachment_file)
                            <div>
                                <div style="font-size:0.75rem; font-weight:800; color:var(--portal-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;">
                                    Teacher Reference Handout
                                </div>
                                <a href="{{ Storage::disk('public')->url($assignment->attachment_file) }}" target="_blank" style="display:flex; align-items:center; gap:14px; background:white; border:1.5px solid var(--portal-line); border-radius:10px; padding:14px 18px; text-decoration:none; transition:border-color 0.2s;">
                                    <div style="width:40px; height:40px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center;">
                                        <i data-lucide="file-text" style="width:20px;height:20px;"></i>
                                    </div>
                                    <div style="flex:1;">
                                        <div style="font-weight:800; font-size:0.88rem; color:var(--portal-navy-dark);">
                                            {{ $assignment->attachment_name ?: 'Download Reference Document' }}
                                        </div>
                                        <div style="font-size:0.74rem; color:var(--portal-muted);">Click to open or download file</div>
                                    </div>
                                    <div style="color:var(--portal-navy); font-weight:700; font-size:0.82rem; display:flex; align-items:center; gap:6px;">
                                        <span>Download</span>
                                        <i data-lucide="download" style="width:16px;height:16px;"></i>
                                    </div>
                                </a>
                            </div>
                        @endif

                        {{-- ═══════ YOUR WORK Section (Google Classroom Style) ═══════ --}}
                        @if($assignment->type !== 'announcement')
                        <div class="your-work-section">
                            <div class="your-work-header">
                                <div class="your-work-title">
                                    <i data-lucide="upload" style="width:16px;height:16px;"></i>
                                    Your Work
                                </div>
                                @if($sub && $sub->has_file && $sub->status !== 'graded')
                                    <span style="font-size:0.72rem; font-weight:700; color:#16a34a; display:flex; align-items:center; gap:4px;">
                                        <i data-lucide="check-circle" style="width:13px;height:13px;"></i> Turned In
                                    </span>
                                @endif
                            </div>

                            @if($sub && $sub->status === 'graded')
                                {{-- ── GRADED STATE ── --}}
                                <div class="grade-result-box">
                                    <div>
                                        <div style="font-size:0.72rem; font-weight:700; color:#166534; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:4px;">Your Score</div>
                                        <div class="grade-score">
                                            {{ number_format($sub->grade, 0) }}<span class="grade-score-max"> / {{ $assignment->max_points ?? 100 }}</span>
                                        </div>
                                    </div>
                                    <span class="status-pill status-done" style="font-size:0.7rem; padding:4px 12px;">Graded</span>
                                </div>

                                @if($sub->feedback)
                                    <div class="feedback-box" style="margin-top:12px;">
                                        <div style="font-weight:800; font-size:0.76rem; color:#92400e; margin-bottom:4px; display:flex; align-items:center; gap:6px;">
                                            <i data-lucide="message-square" style="width:13px;height:13px;"></i> Teacher Feedback
                                        </div>
                                        {{ $sub->feedback }}
                                    </div>
                                @endif

                                @if($sub->has_file)
                                    <a href="{{ $sub->file_url }}" target="_blank" class="submitted-file-card" style="margin-top:12px;">
                                        <div class="file-preview-icon {{ $sub->is_pdf ? 'pdf' : ($sub->is_doc ? 'doc' : ($sub->is_image ? 'img' : 'default')) }}">
                                            <i data-lucide="{{ $sub->is_pdf ? 'file-text' : ($sub->is_doc ? 'file-type' : ($sub->is_image ? 'image' : 'file')) }}" style="width:20px;height:20px;"></i>
                                        </div>
                                        <div class="file-preview-info">
                                            <div class="file-preview-name">{{ $sub->file_name }}</div>
                                            <div class="file-preview-meta">
                                                {{ strtoupper($sub->file_extension) }} • {{ $sub->formatted_file_size }}
                                                @if($sub->submitted_at) • Submitted {{ $sub->submitted_at->format('M d, Y g:i A') }}@endif
                                            </div>
                                        </div>
                                        <div style="color:var(--portal-navy); display:flex; align-items:center; gap:4px; font-size:0.78rem; font-weight:700; flex-shrink:0;">
                                            <i data-lucide="external-link" style="width:14px;height:14px;"></i> View
                                        </div>
                                    </a>
                                @endif

                                @if($sub->submission_text)
                                    <div style="margin-top:10px; font-size:0.82rem; color:var(--portal-navy-dark); background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
                                        <div style="font-weight:800; font-size:0.72rem; color:var(--portal-muted); margin-bottom:4px;">YOUR NOTES</div>
                                        {{ $sub->submission_text }}
                                    </div>
                                @endif

                            @elseif($sub && $sub->has_file)
                                {{-- ── SUBMITTED STATE (not yet graded) ── --}}
                                <a href="{{ $sub->file_url }}" target="_blank" class="submitted-file-card">
                                    <div class="file-preview-icon {{ $sub->is_pdf ? 'pdf' : ($sub->is_doc ? 'doc' : ($sub->is_image ? 'img' : 'default')) }}">
                                        <i data-lucide="{{ $sub->is_pdf ? 'file-text' : ($sub->is_doc ? 'file-type' : ($sub->is_image ? 'image' : 'file')) }}" style="width:20px;height:20px;"></i>
                                    </div>
                                    <div class="file-preview-info">
                                        <div class="file-preview-name">{{ $sub->file_name }}</div>
                                        <div class="file-preview-meta">
                                            {{ strtoupper($sub->file_extension) }} • {{ $sub->formatted_file_size }}
                                            @if($sub->submitted_at) • Submitted {{ $sub->submitted_at->format('M d, Y g:i A') }}@endif
                                        </div>
                                    </div>
                                    <div style="color:var(--portal-navy); display:flex; align-items:center; gap:4px; font-size:0.78rem; font-weight:700; flex-shrink:0;">
                                        <i data-lucide="external-link" style="width:14px;height:14px;"></i> View
                                    </div>
                                </a>

                                @if($sub->submission_text)
                                    <div style="margin-top:10px; font-size:0.82rem; color:var(--portal-navy-dark); background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
                                        <div style="font-weight:800; font-size:0.72rem; color:var(--portal-muted); margin-bottom:4px;">YOUR NOTES</div>
                                        {{ $sub->submission_text }}
                                    </div>
                                @endif

                                {{-- Unsubmit / Retract --}}
                                <form method="POST" action="{{ route('student.assignments.unsubmit', $assignment) }}" onsubmit="return confirm('Are you sure you want to retract your submission? Your attached file will be removed.');">
                                    @csrf
                                    <button type="submit" class="submit-work-btn danger">
                                        <i data-lucide="undo-2" style="width:16px;height:16px;"></i>
                                        Unsubmit / Replace Work
                                    </button>
                                </form>

                            @else
                                {{-- ── UPLOAD STATE (No submission yet) ── --}}
                                @if($assignment->isPastDue())
                                    <div style="background:#fef2f2; border:1.5px solid #fecaca; border-radius:12px; padding:18px 20px; text-align:center; color:#991b1b; margin-top:8px;">
                                        <div style="display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:50%; background:#fee2e2; margin-bottom:8px;">
                                            <i data-lucide="clock-alert" style="width:20px;height:20px; color:#dc2626;"></i>
                                        </div>
                                        <h5 style="margin:0 0 4px 0; font-weight:800; font-size:0.95rem; color:#991b1b;">Submissions Closed</h5>
                                        <p style="margin:0; font-size:0.82rem; color:#b91c1c;">This assignment is past due. Late submissions are not permitted.</p>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" id="submitForm-{{ $assignment->id }}" onsubmit="return validateTurnIn(event, {{ $assignment->id }});">
                                        @csrf

                                        <div id="fileError-{{ $assignment->id }}" class="turnin-error-alert" style="display:none;">
                                            <i data-lucide="alert-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
                                            <span>Attachment required! Please upload your document or file before turning in your assignment (Kailangan may attachment na i-upload para ma-turn in).</span>
                                        </div>

                                        <div class="upload-dropzone" id="dropzone-{{ $assignment->id }}" onclick="document.getElementById('fileInput-{{ $assignment->id }}').click()">
                                            <input type="file" name="submission_file" id="fileInput-{{ $assignment->id }}" accept=".doc,.docx,.pdf,.jpg,.jpeg,.png,.webp" style="display:none;" onchange="handleFileSelect({{ $assignment->id }}, this)">
                                            <div class="upload-dropzone-icon">
                                                <i data-lucide="upload-cloud" style="width:24px;height:24px;"></i>
                                            </div>
                                            <div class="upload-dropzone-text">Click or drag file here to attach</div>
                                            <div class="upload-dropzone-hint">Supported: PDF, DOC, DOCX, JPG, PNG, WEBP • Max 10MB</div>
                                        </div>

                                        <div id="filePreview-{{ $assignment->id }}" style="display:none;"></div>

                                        <textarea name="submission_text" class="submission-notes-input" placeholder="Add private notes for the teacher (optional)..." maxlength="2000"></textarea>

                                        <button type="submit" class="submit-work-btn primary" id="submitBtn-{{ $assignment->id }}">
                                            <i data-lucide="send" style="width:16px;height:16px;"></i>
                                            Turn In Assignment
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endif

<script>
    function openTaskModal(id) {
        const modal = document.getElementById('taskModal-' + id);
        if (modal) modal.classList.add('active');
    }

    function closeTaskModal(id) {
        const modal = document.getElementById('taskModal-' + id);
        if (modal) modal.classList.remove('active');
    }

    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });

    /**
     * File upload handling with preview and drag-and-drop.
     */
    function handleFileSelect(assignmentId, input) {
        const file = input.files[0];
        const previewContainer = document.getElementById('filePreview-' + assignmentId);
        const submitBtn = document.getElementById('submitBtn-' + assignmentId);
        const dropzone = document.getElementById('dropzone-' + assignmentId);

        if (!file) {
            previewContainer.style.display = 'none';
            submitBtn.disabled = true;
            dropzone.style.display = '';
            return;
        }

        // Validate file size client-side (10MB)
        if (file.size > 10 * 1024 * 1024) {
            alert('File size exceeds 10MB limit. Please choose a smaller file.');
            input.value = '';
            return;
        }

        // Validate file type client-side
        const allowedExts = ['doc', 'docx', 'pdf', 'jpg', 'jpeg', 'png', 'webp'];
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExts.includes(ext)) {
            alert('Unsupported file type. Allowed: PDF, DOC, DOCX, JPG, PNG, WEBP');
            input.value = '';
            return;
        }

        // Determine icon
        let iconClass = 'default';
        let iconName = 'file';
        if (['pdf'].includes(ext)) { iconClass = 'pdf'; iconName = 'file-text'; }
        else if (['doc', 'docx'].includes(ext)) { iconClass = 'doc'; iconName = 'file-type'; }
        else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) { iconClass = 'img'; iconName = 'image'; }

        // Format file size
        const size = file.size;
        let sizeStr;
        if (size < 1024) sizeStr = size + ' B';
        else if (size < 1024 * 1024) sizeStr = (size / 1024).toFixed(1) + ' KB';
        else sizeStr = (size / (1024 * 1024)).toFixed(1) + ' MB';

        previewContainer.innerHTML = `
            <div class="file-preview-card">
                <div class="file-preview-icon ${iconClass}">
                    <i data-lucide="${iconName}" style="width:20px;height:20px;"></i>
                </div>
                <div class="file-preview-info">
                    <div class="file-preview-name">${file.name}</div>
                    <div class="file-preview-meta">${ext.toUpperCase()} • ${sizeStr}</div>
                </div>
                <button type="button" class="file-remove-btn" onclick="removeFile(${assignmentId})" title="Remove file">
                    <i data-lucide="x" style="width:16px;height:16px;"></i>
                </button>
            </div>
        `;
        previewContainer.style.display = 'block';
        dropzone.style.display = 'none';
        dropzone.classList.remove('has-error');
        const errDiv = document.getElementById('fileError-' + assignmentId);
        if (errDiv) errDiv.style.display = 'none';
        submitBtn.disabled = false;

        // Re-init Lucide icons in the preview
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function removeFile(assignmentId) {
        const input = document.getElementById('fileInput-' + assignmentId);
        const previewContainer = document.getElementById('filePreview-' + assignmentId);
        const submitBtn = document.getElementById('submitBtn-' + assignmentId);
        const dropzone = document.getElementById('dropzone-' + assignmentId);
        const errDiv = document.getElementById('fileError-' + assignmentId);

        input.value = '';
        previewContainer.style.display = 'none';
        previewContainer.innerHTML = '';
        dropzone.style.display = '';
        dropzone.classList.remove('has-error');
        if (errDiv) errDiv.style.display = 'none';
        submitBtn.disabled = false;
    }

    function validateTurnIn(e, assignmentId) {
        const input = document.getElementById('fileInput-' + assignmentId);
        const errDiv = document.getElementById('fileError-' + assignmentId);
        const dropzone = document.getElementById('dropzone-' + assignmentId);

        if (!input || !input.files || input.files.length === 0) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            if (errDiv) {
                errDiv.style.display = 'flex';
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            if (dropzone) {
                dropzone.classList.remove('has-error');
                void dropzone.offsetWidth; // retrigger shake animation
                dropzone.classList.add('has-error');
            }
            alert('Attachment Required: Please upload your document or file before turning in your assignment.\n\n(Paalala: Kailangan may attachment na i-upload bago ma-turn in ang assignment.)');
            return false;
        }
        return true;
    }

    // Drag and drop support for all dropzones
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.upload-dropzone').forEach(function(dz) {
            const assignmentId = dz.id.replace('dropzone-', '');
            const fileInput = document.getElementById('fileInput-' + assignmentId);

            dz.addEventListener('dragover', function(e) {
                e.preventDefault();
                dz.classList.add('dragover');
            });

            dz.addEventListener('dragleave', function(e) {
                e.preventDefault();
                dz.classList.remove('dragover');
            });

            dz.addEventListener('drop', function(e) {
                e.preventDefault();
                dz.classList.remove('dragover');
                if (e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelect(parseInt(assignmentId), fileInput);
                }
            });
        });
    });
</script>
@endsection
