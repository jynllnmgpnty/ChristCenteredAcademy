@extends('layouts.dashboard')

@section('title', 'DepEd Term Gradebook & SF9 Console')
@section('page_title', 'Term Gradebook: ' . ($assignment->subject->name ?? 'Subject') . ' - ' . ($assignment->grade_level ?? ''))

@section('content')
@php
    $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
    $subjectName = optional($assignment->subject)->name ?? 'Subject';
    $schoolYearName = optional($assignment->schoolYear)->name ?? 'Current SY';

    $preparedStudents = $students->map(function($st) {
        $mi = $st->middle_name ? ' ' . mb_substr($st->middle_name, 0, 1) . '.' : '';
        return [
            'id' => $st->id,
            'lrn' => $st->lrn ?: 'N/A',
            'name' => $st->last_name . ', ' . $st->first_name . $mi,
            'gender' => $st->gender ?: '',
        ];
    })->values()->all();

    $preparedTermGrades = [];
    foreach ($existingGrades as $sid => $gList) {
        $qGrade = $gList->firstWhere('quarter', $selectedQuarter);
        if ($qGrade && $qGrade->grade_value !== null) {
            $preparedTermGrades[(string)$sid] = (float)$qGrade->grade_value;
        }
    }

    $savedRecord = $classRecord ? [
        'preset' => $classRecord->preset,
        'transmute' => $classRecord->transmute,
        'components' => $classRecord->components,
        'scores' => $classRecord->scores,
    ] : null;
@endphp

<!-- SheetJS for XLSX/CSV import/export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<style>
    /* CCA Design System Tokens & Gradebook Styling */
    :root {
        --cca-navy: #07095a;
        --cca-navy-dark: #040638;
        --cca-navy-light: #16197e;
        --cca-navy-subtle: #f0f3fa;
        --cca-gold: #ffde1b;
        --cca-gold-hover: #e6c817;
        --cca-gold-subtle: #fffde6;
        --cca-border: #e2e8f0;
        --cca-ink: #1e293b;
        --cca-muted: #64748b;
        --cca-surface: #ffffff;
        --font-num: "IBM Plex Mono", ui-monospace, Menlo, Consolas, monospace;
        --gb-g0: #eef4ff; --gb-g0-border: #c7dbfc; --gb-g0-text: #1d4ed8;
        --gb-g1: #ecfdf5; --gb-g1-border: #a7f3d0; --gb-g1-text: #047857;
        --gb-g2: #fffbeb; --gb-g2-border: #fde68a; --gb-g2-text: #b45309;
        --gb-g3: #f5f3ff; --gb-g3-border: #ddd6fe; --gb-g3-text: #6d28d9;
        --gb-g4: #fdf2f8; --gb-g4-border: #fbcfe8; --gb-g4-text: #be185d;
    }

    .gb-console-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 100%;
        margin: 0 auto;
    }

    /* Top Command Header */
    .gb-header-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 20px 24px;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .gb-title-group {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .gb-title-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--cca-navy), var(--cca-navy-light));
        color: var(--cca-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 14px rgba(7, 9, 90, 0.15);
        flex-shrink: 0;
    }

    .gb-title-text h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--cca-navy);
        line-height: 1.25;
        letter-spacing: -0.01em;
    }

    .gb-title-text p {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: var(--cca-muted);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .gb-badge-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        background: var(--cca-navy-subtle);
        color: var(--cca-navy);
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.78rem;
    }

    .gb-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .gb-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .gb-btn-outline {
        background: #ffffff;
        border-color: var(--cca-border);
        color: var(--cca-navy);
    }
    .gb-btn-outline:hover {
        background: var(--cca-navy-subtle);
        border-color: var(--cca-navy);
        color: var(--cca-navy);
    }

    .gb-btn-primary {
        background: var(--cca-navy);
        color: #ffffff;
        border-color: var(--cca-navy);
        box-shadow: 0 3px 8px rgba(7, 9, 90, 0.2);
    }
    .gb-btn-primary:hover {
        background: var(--cca-navy-light);
        color: #ffffff;
    }

    .gb-btn-gold {
        background: var(--cca-gold);
        color: var(--cca-navy);
        border-color: #f0cf13;
        font-weight: 700;
        box-shadow: 0 3px 8px rgba(255, 222, 27, 0.35);
    }
    .gb-btn-gold:hover {
        background: var(--cca-gold-hover);
        color: var(--cca-navy);
    }

    /* Meta Selectors & Grading Parameters Bar */
    .gb-meta-grid {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 18px 22px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);
    }

    .gb-field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .gb-field-label {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        color: var(--cca-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .gb-select {
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.88rem;
        color: var(--cca-ink);
        font-weight: 500;
        width: 100%;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
        outline: none;
    }
    .gb-select:focus {
        border-color: var(--cca-navy);
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
    }

    .gb-field-hint {
        font-size: 0.74rem;
        color: var(--cca-muted);
        line-height: 1.3;
    }

    /* Live Analytics & Action Toolbar */
    .gb-toolbar-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 14px 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.02);
    }

    .gb-stats-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px;
        font-size: 0.86rem;
        color: var(--cca-muted);
    }

    .gb-stat-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .gb-stat-item b {
        font-family: var(--font-num);
        color: var(--cca-navy);
        font-size: 0.95rem;
        font-weight: 700;
    }

    .gb-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-family: var(--font-num);
        font-weight: 700;
    }

    .gb-chip.ok {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .gb-chip.bad {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .gb-toolbar-btns {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .gb-notification-strip {
        font-size: 0.84rem;
        padding: 10px 16px;
        border-radius: 10px;
        display: none;
        align-items: center;
        gap: 10px;
        margin-bottom: -10px;
    }
    .gb-notification-strip.show { display: flex; }
    .gb-notification-strip.warn {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .gb-notification-strip.err {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .gb-notification-strip.ok {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    /* Spreadsheet Grid Container */
    .gb-grid-scroll-box {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        overflow-x: auto;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        position: relative;
        max-height: 75vh;
    }

    .gb-table {
        border-collapse: separate;
        border-spacing: 0;
        width: max-content;
        min-width: 100%;
        font-size: 0.82rem;
        color: var(--cca-ink);
    }

    .gb-table th, .gb-table td {
        padding: 6px 8px;
        border-bottom: 1px solid var(--cca-border);
        border-right: 1px solid var(--cca-border);
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
    }
    .gb-table th:last-child, .gb-table td:last-child {
        border-right: none;
    }

    .gb-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        font-weight: 700;
        color: var(--cca-navy);
        background: #f8fafc;
    }

    /* Sticky Learner Name Column */
    .name-col {
        position: sticky;
        left: 0;
        z-index: 20;
        background: #ffffff;
        text-align: left !important;
        min-width: 230px;
        max-width: 260px;
        box-shadow: 2px 0 6px rgba(0, 0, 0, 0.04);
    }
    thead th.name-col {
        z-index: 30;
        background: #f8fafc;
    }
    .name-col-inner {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 4px 6px;
    }
    .learner-name {
        font-weight: 700;
        color: var(--cca-navy);
        font-size: 0.85rem;
    }
    .learner-meta {
        font-size: 0.72rem;
        color: var(--cca-muted);
        display: flex;
        gap: 6px;
        align-items: center;
    }

    /* Component Group Theme Colors */
    .g-0 { background: var(--gb-g0) !important; color: var(--gb-g0-text); }
    .g-1 { background: var(--gb-g1) !important; color: var(--gb-g1-text); }
    .g-2 { background: var(--gb-g2) !important; color: var(--gb-g2-text); }
    .g-3 { background: var(--gb-g3) !important; color: var(--gb-g3-text); }
    .g-4 { background: var(--gb-g4) !important; color: var(--gb-g4-text); }

    .g-0.off, .g-1.off, .g-2.off, .g-3.off, .g-4.off {
        background: #f1f5f9 !important;
        opacity: 0.65;
    }

    .ghead-controls {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
        text-align: left;
        padding: 4px 2px;
    }

    .ghead-controls input[data-k="cname"] {
        font-weight: 700;
        width: 170px;
        font-size: 0.85rem;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 6px;
        padding: 4px 8px;
        background: #ffffff;
    }

    .ghead-controls .pct-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-weight: 700;
        background: rgba(255,255,255,0.8);
        padding: 2px 6px;
        border-radius: 6px;
        border: 1px solid rgba(0,0,0,0.1);
    }
    .ghead-controls .pct-badge input {
        width: 48px;
        text-align: right;
        font-family: var(--font-num);
        border: 1px solid rgba(0,0,0,0.2);
        border-radius: 4px;
        padding: 2px 4px;
    }

    .ghead-controls select {
        font-size: 0.78rem;
        padding: 4px 6px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid rgba(0,0,0,0.15);
    }

    .ghead-controls .add-col-btn {
        padding: 3px 8px;
        font-size: 0.76rem;
        font-weight: 700;
        background: #ffffff;
        border: 1px solid rgba(0,0,0,0.2);
        border-radius: 6px;
        cursor: pointer;
        color: var(--cca-navy);
    }
    .ghead-controls .add-col-btn:hover {
        background: var(--cca-navy);
        color: #ffffff;
    }

    .ghead-controls .del-comp-btn {
        border: none;
        background: transparent;
        color: var(--cca-muted);
        font-size: 1.1rem;
        font-weight: bold;
        cursor: pointer;
        padding: 2px 6px;
        border-radius: 4px;
    }
    .ghead-controls .del-comp-btn.armed {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Column Header & Subheader */
    .colhead-box {
        display: flex;
        flex-direction: column;
        gap: 4px;
        align-items: stretch;
        min-width: 90px;
    }
    .colhead-top {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .colhead-top input[type="text"] {
        width: 100%;
        font-size: 0.78rem;
        font-weight: 600;
        text-align: center;
        padding: 3px 4px;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 4px;
        background: #ffffff;
    }
    .colhead-top .del-col-btn {
        border: none;
        background: transparent;
        color: var(--cca-muted);
        cursor: pointer;
        padding: 0 4px;
        font-size: 0.95rem;
    }
    .colhead-top .del-col-btn.armed {
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 4px;
    }

    .mini-hps-box {
        display: flex;
        align-items: center;
        gap: 4px;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--cca-muted);
    }
    .mini-hps-box input {
        width: 52px;
        font-family: var(--font-num);
        font-size: 0.78rem;
        text-align: center;
        padding: 2px 4px;
        border: 1px solid rgba(0,0,0,0.18);
        border-radius: 4px;
        background: #ffffff;
    }

    /* Cell Score Inputs */
    td input[data-k="score"] {
        width: 64px;
        text-align: center;
        font-family: var(--font-num);
        padding: 5px 6px;
        border: 1px solid var(--cca-border);
        border-radius: 6px;
        font-size: 0.86rem;
        font-weight: 500;
        background: #ffffff;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    td input[data-k="score"]:focus {
        border-color: var(--cca-navy);
        box-shadow: 0 0 0 2px rgba(7, 9, 90, 0.15);
        outline: none;
    }
    td input[data-k="score"].invalid {
        border-color: #ef4444 !important;
        background: #fef2f2 !important;
        color: #b91c1c !important;
    }

    /* Computations Columns */
    .num {
        font-family: var(--font-num);
        font-variant-numeric: tabular-nums;
    }
    .calc-cell {
        font-size: 0.8rem;
        color: var(--cca-muted);
        font-weight: 500;
        min-width: 54px;
    }
    .ig-cell {
        font-weight: 700;
        color: var(--cca-navy);
        font-size: 0.88rem;
        background: #fafafa;
        min-width: 60px;
    }
    .tg-cell {
        font-weight: 800;
        font-size: 1.02rem;
        color: var(--cca-navy);
        background: #fffde6;
        min-width: 64px;
    }
    .tg-cell.fail {
        color: #dc2626 !important;
        background: #fee2e2 !important;
    }
    .desc-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        text-align: center;
        min-width: 90px;
    }
    .desc-advancing { background: #dcfce7; color: #166534; }
    .desc-benchmarking { background: #e0e7ff; color: #3730a3; }
    .desc-connecting { background: #fef9c3; color: #854d0e; }
    .desc-developing { background: #ffedd5; color: #9a3412; }
    .desc-emerging { background: #fee2e2; color: #991b1b; }

    /* Footer Reference / Transmutation Drawer */
    .gb-reference-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 22px 26px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);
    }
    .gb-ref-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 24px;
    }
    .gb-ref-box h3 {
        margin: 0 0 12px;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--cca-navy);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .gb-ref-box ol, .gb-ref-box ul {
        margin: 0;
        padding-left: 20px;
        font-size: 0.84rem;
        color: var(--cca-muted);
        line-height: 1.55;
    }
    .gb-ttable-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 6px 14px;
        margin-top: 14px;
        font-size: 0.78rem;
    }
    .gb-ttable-row {
        display: flex;
        justify-content: space-between;
        padding: 3px 0;
        border-bottom: 1px dashed var(--cca-border);
    }

    /* Save Spinner */
    .spinner-border-sm {
        display: inline-block;
        width: 1rem;
        height: 1rem;
        vertical-align: -0.125em;
        border: 0.15em solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spinner-border .75s linear infinite;
    }
    @keyframes spinner-border {
        to { transform: rotate(360deg); }
    }
</style>

<div class="gb-console-wrap">

    <!-- 1. Top Command Header -->
    <div class="gb-header-card">
        <div class="gb-title-group">
            <div class="gb-title-icon">
                <i data-lucide="calculator" style="width:26px;height:26px;"></i>
            </div>
            <div class="gb-title-text">
                <h1>{{ $subjectName }} — DepEd Term Gradebook</h1>
                <p>
                    <span class="gb-badge-tag"><i data-lucide="graduation-cap" style="width:13px;height:13px;"></i> {{ $gradeLevel }}</span>
                    <span class="gb-badge-tag"><i data-lucide="calendar" style="width:13px;height:13px;"></i> {{ $schoolYearName }}</span>
                    <span>• DepEd Form 138 / SF9 Encoding Console</span>
                </p>
            </div>
        </div>

        <div class="gb-header-actions">
            <a href="{{ route('teacher.grades.index') }}" class="gb-btn gb-btn-outline">
                <i data-lucide="arrow-left" style="width:16px;height:16px;"></i> Back to SF9 Console
            </a>
            <button type="button" id="saveGradebookBtn" class="gb-btn gb-btn-gold">
                <i data-lucide="save" style="width:16px;height:16px;"></i>
                <span id="saveBtnText">Save Official Grades</span>
            </button>
        </div>
    </div>

    <!-- 2. Meta Selectors & Grading Parameters Bar -->
    <div class="gb-meta-grid">
        <div class="gb-field-group">
            <label class="gb-field-label">Subject Assignment</label>
            <select id="mAssignmentSelect" class="gb-select">
                @foreach(($teacherAssignments ?? []) as $ta)
                    <option value="{{ $ta->id }}" {{ $ta->id === $assignment->id ? 'selected' : '' }}>
                        {{ $ta->subject->name ?? 'Subject' }} ({{ $ta->grade_level }})
                    </option>
                @endforeach
            </select>
            <span class="gb-field-hint">Switch to another class you teach</span>
        </div>

        <div class="gb-field-group">
            <label class="gb-field-label">SELECT GRADING TERM</label>
            <select id="mQuarterSelect" class="gb-select">
                <option value="1" {{ ($selectedQuarter ?? 1) === 1 ? 'selected' : '' }}>Term 1 (First Quarter)</option>
                <option value="2" {{ ($selectedQuarter ?? 1) === 2 ? 'selected' : '' }}>Term 2 (Second Quarter)</option>
                <option value="3" {{ ($selectedQuarter ?? 1) === 3 ? 'selected' : '' }}>Term 3 (Third Quarter)</option>
            </select>
            <span class="gb-field-hint">Term for official Form 138 computation</span>
        </div>

        <div class="gb-field-group">
            <label class="gb-field-label">Weight Preset</label>
            <select id="presetSelect" class="gb-select">
                <!-- Populated dynamically via JS -->
            </select>
            <span class="gb-field-hint">Loads standard DepEd relative percentage weights</span>
        </div>

        <div class="gb-field-group">
            <label class="gb-field-label">Grade Conversion Method</label>
            <select id="transmuteSelect" class="gb-select">
                <option value="adjusted">Adjusted Transmutation (DepEd Order 015, s. 2026)</option>
                <option value="none">Zero-Based / Raw Rounded (No Transmutation)</option>
            </select>
            <span class="gb-field-hint">Lowest reported grade mark is 60</span>
        </div>
    </div>

    <!-- 3. Real-Time Stats & Action Toolbar -->
    <div class="gb-toolbar-card">
        <div class="gb-stats-strip" id="statsStrip">
            <!-- Populated via JS -->
        </div>

        <div class="gb-toolbar-btns">
            <button type="button" id="addCompBtn" class="gb-btn gb-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                <i data-lucide="plus" style="width:14px;height:14px;"></i> Add Component
            </button>
            <span class="gb-chip ok" id="wTotalChip">Total 100%</span>

            <div style="height:20px;width:1px;background:var(--cca-border);margin:0 4px;"></div>

            <button type="button" id="importBtn" class="gb-btn gb-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                <i data-lucide="upload" style="width:14px;height:14px;"></i> Import Spreadsheet
            </button>
            <button type="button" id="exportXlsxBtn" class="gb-btn gb-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                <i data-lucide="file-spreadsheet" style="width:14px;height:14px;"></i> Export XLSX
            </button>
            <button type="button" id="copyCsvBtn" class="gb-btn gb-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                <i data-lucide="copy" style="width:14px;height:14px;"></i> Copy CSV
            </button>
            <button type="button" id="resetClassBtn" class="gb-btn gb-btn-outline" style="font-size:0.8rem;padding:6px 12px;color:#dc2626;">
                <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i> Reset
            </button>

            <!-- Hidden File Input for Import -->
            <input type="file" id="importFileInput" accept=".xlsx,.xls,.csv" style="display:none;">
        </div>
    </div>

    <!-- Notifications & Warnings Strip -->
    <div id="noticeBox" class="gb-notification-strip"></div>

    <!-- 4. Interactive Spreadsheet Table -->
    <div class="gb-grid-scroll-box">
        <table id="gradebookGrid" class="gb-table">
            <!-- Table dynamically constructed by Gradebook Engine -->
        </table>
    </div>

    <!-- 5. DepEd Transmutation Reference & Computation Guide -->
    <div class="gb-reference-card">
        <div class="gb-ref-grid">
            <div class="gb-ref-box">
                <h3><i data-lucide="help-circle" style="width:16px;height:16px;vertical-align:-2px;color:var(--cca-navy);"></i> DepEd Computation Standards</h3>
                <ol>
                    <li><strong>Percentage Score (PS)</strong>: Total Raw Scores scored divided by Total Highest Possible Score (HPS) &times; 100.</li>
                    <li><strong>Weighted Score (WS)</strong>: Percentage Score &times; Component Weight (e.g., PS &times; 50% for Performance Tasks).</li>
                    <li><strong>Initial Grade (IG)</strong>: Sum of all Weighted Scores across active components.</li>
                    <li><strong>Transmuted Term Grade (TG)</strong>: Transmuted using DepEd Order No. 015, s. 2026 conversion table (Lowest mark is 60).</li>
                </ol>
            </div>
            <div class="gb-ref-box">
                <h3><i data-lucide="info" style="width:16px;height:16px;vertical-align:-2px;color:var(--cca-navy);"></i> Console Features &amp; Shortkeys</h3>
                <ul>
                    <li><strong>Keyboard Navigation</strong>: Press <kbd style="background:#f1f5f9;border:1px solid #cbd5e1;padding:1px 5px;border-radius:4px;font-family:var(--font-num);">Enter</kbd> to move cursor down to the same column for the next learner; press <kbd style="background:#f1f5f9;border:1px solid #cbd5e1;padding:1px 5px;border-radius:4px;font-family:var(--font-num);">Shift + Enter</kbd> to move up.</li>
                    <li><strong>Combine by Share Mode</strong>: Used for periodic summative tests and quarterly exams where each column has its own relative weight share.</li>
                    <li><strong>Real-time Sync</strong>: Clicking <em>Save Official Grades</em> updates your class record breakdown and commits official Term Grades to student SF9 report cards and parent portals.</li>
                </ul>
            </div>
        </div>

        <details style="margin-top:20px;border-top:1px solid var(--cca-border);padding-top:14px;">
            <summary style="cursor:pointer;font-weight:700;color:var(--cca-navy);font-size:0.88rem;">
                <i data-lucide="table" style="width:15px;height:15px;vertical-align:-2px;"></i> View DepEd Order No. 015, s. 2026 Adjusted Transmutation Scale (41 Tiers)
            </summary>
            <div class="gb-ttable-grid" id="transmutationTableDisplay"></div>
        </details>
    </div>

</div>

<!-- Pass Initial Backend Server State to Client Engine -->
<script>
    window.CCA_GRADEBOOK_DATA = {
        assignmentId: {{ (int)$assignment->id }},
        quarter: {{ (int)$selectedQuarter }},
        gradeLevel: {!! json_encode($gradeLevel) !!},
        isKinder: {!! json_encode(in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true)) !!},
        subjectName: {!! json_encode($subjectName) !!},
        schoolYearName: {!! json_encode($schoolYearName) !!},
        defaultPreset: {!! json_encode($defaultPreset) !!},
        saveUrl: {!! json_encode(route('teacher.grades.saveClassRecord', $assignment)) !!},
        csrfToken: {!! json_encode(csrf_token()) !!},
        students: {!! json_encode($preparedStudents) !!},
        savedRecord: {!! json_encode($savedRecord) !!},
        existingTermGrades: {!! json_encode($preparedTermGrades) !!}
    };
</script>

<!-- Gradebook Interactive Spreadsheet & Computation Engine -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const DATA = window.CCA_GRADEBOOK_DATA;

    // DepEd Order No. 015, s. 2026 Transmutation Table: [Minimum Initial Grade, Transmuted Term Grade]
    const TRANS_TABLE = [
        [99.50, 100], [98.32, 99], [97.14, 98], [95.96, 97], [94.78, 96],
        [93.60, 95], [92.42, 94], [91.24, 93], [90.06, 92], [88.88, 91],
        [87.70, 90], [86.52, 89], [85.34, 88], [84.16, 87], [82.98, 86],
        [81.80, 85], [80.62, 84], [79.44, 83], [78.26, 82], [77.08, 81],
        [75.90, 80], [74.72, 79], [73.54, 78], [72.36, 77], [71.18, 76],
        [70.00, 75], [65.34, 74], [60.67, 73], [56.01, 72], [51.34, 71],
        [46.67, 70], [42.01, 69], [37.34, 68], [32.68, 67], [28.01, 66],
        [23.35, 65], [18.68, 64], [14.01, 63], [9.35, 62], [4.68, 61],
        [0.00, 60]
    ];

    const PRESETS = [
        { id: "g1-6-languages", label: "Grades 1–6: Languages (English, Filipino), AP, ESP / Values (30/50/20)", w: [30, 50, 20] },
        { id: "g1-6-scimath", label: "Grades 1–6: Science & Mathematics (40/40/20)", w: [40, 40, 20] },
        { id: "g4-6-mapeh-epp", label: "Grades 4–6: MAPEH & EPP / TLE (20/60/20)", w: [20, 60, 20] },
        { id: "g1-6-core", label: "Grades 1–6: General Elementary Core (20/50/30)", w: [20, 50, 30] },
        { id: "kinder-milestones", label: "Kindergarten: Developmental Checklist & Portfolios (0/100/0)", w: [0, 100, 0] },
        { id: "custom", label: "Custom Component Weights", w: null }
    ];

    let uidCounter = 0;
    const nid = (prefix) => prefix + (++uidCounter) + "_" + Math.random().toString(36).slice(2, 6);
    const round2 = (num) => Math.round((num + Number.EPSILON) * 100) / 100;

    function transmute(initialGrade) {
        for (const [minScore, transmutedGrade] of TRANS_TABLE) {
            if (initialGrade >= minScore) return transmutedGrade;
        }
        return 60;
    }

    function getDescriptor(termGrade) {
        if (termGrade >= 90) return { label: "Advancing", css: "desc-advancing" };
        if (termGrade >= 80) return { label: "Benchmarking", css: "desc-benchmarking" };
        if (termGrade >= 75) return { label: "Connecting", css: "desc-connecting" };
        if (termGrade >= 65) return { label: "Developing", css: "desc-developing" };
        return { label: "Emerging", css: "desc-emerging" };
    }

    function isNumeric(val) {
        return val !== null && val !== "" && val !== undefined && Number.isFinite(Number(val));
    }

    function isValidScore(val, hps) {
        return isNumeric(val) && Number(val) >= 0 && Number(val) <= Number(hps);
    }

    // Initialize State from Saved Database Record or Standard DepEd Blueprint
    let state = initializeState();

    function initializeState() {
        if (DATA.savedRecord && DATA.savedRecord.components && DATA.savedRecord.components.length > 0) {
            const comps = DATA.savedRecord.components;
            const cols = {};
            comps.forEach(c => {
                cols[c.id] = c.columns || [];
            });

            // Map learners and restore their scores
            const rawScores = DATA.savedRecord.scores || {};
            const learners = DATA.students.map(st => ({
                id: st.id,
                lrn: st.lrn,
                name: st.name,
                gender: st.gender,
                scores: rawScores[st.id] || {}
            }));

            return {
                preset: DATA.savedRecord.preset || DATA.defaultPreset,
                transmute: DATA.savedRecord.transmute || "adjusted",
                components: comps,
                cols: cols,
                learners: learners
            };
        }

        // Fresh default template
        const selectedPreset = PRESETS.find(p => p.id === DATA.defaultPreset) || PRESETS[0];
        const weights = selectedPreset.w || [20, 50, 30];

        const components = [
            { id: "WW", name: "Written or Oral Works", weight: weights[0], mode: "sum" },
            { id: "PT", name: "Product or Performance Tasks", weight: weights[1], mode: "sum" },
            { id: "EX", name: "Quarterly Assessment / Exams", weight: weights[2], mode: "share" }
        ];

        const cols = {
            WW: [
                { id: nid("c"), name: "Quiz 1", hps: 20 },
                { id: nid("c"), name: "Quiz 2", hps: 25 },
                { id: nid("c"), name: "Seatwork", hps: 15 }
            ],
            PT: [
                { id: nid("c"), name: "Task 1", hps: 30 },
                { id: nid("c"), name: "Mini Project", hps: 50 },
                { id: nid("c"), name: "Group Activity", hps: 20 }
            ],
            EX: [
                { id: nid("c"), name: "Summative Test 1", hps: 40, share: 30 },
                { id: nid("c"), name: "Summative Test 2", hps: 40, share: 30 },
                { id: nid("c"), name: "Quarterly Exam", hps: 50, share: 40 }
            ]
        };

        const learners = DATA.students.map(st => ({
            id: st.id,
            lrn: st.lrn,
            name: st.name,
            gender: st.gender,
            scores: {}
        }));

        return {
            preset: selectedPreset.id,
            transmute: "adjusted",
            components: components,
            cols: cols,
            learners: learners
        };
    }

    function weightTotal() {
        return state.components.reduce((acc, c) => acc + (Number(c.weight) || 0), 0);
    }

    function calculateComponentPS(learner, comp) {
        const compCols = state.cols[comp.id] || [];
        if (comp.mode === "share") {
            let num = 0, den = 0;
            for (const col of compCols) {
                const val = learner.scores[col.id];
                if (isValidScore(val, col.hps) && col.hps > 0 && col.share > 0) {
                    num += col.share * (Number(val) / col.hps);
                    den += Number(col.share);
                }
            }
            return den > 0 ? round2((num / den) * 100) : null;
        }

        let rawTotal = 0, hpsTotal = 0;
        for (const col of compCols) {
            const val = learner.scores[col.id];
            if (isValidScore(val, col.hps)) {
                rawTotal += Number(val);
                hpsTotal += Number(col.hps);
            }
        }
        return hpsTotal > 0 ? round2((rawTotal / hpsTotal) * 100) : null;
    }

    function calculateLearner(learner) {
        const result = { ps: {}, ws: {}, ig: null, tg: null };
        let igAccumulator = 0;
        let complete = true;
        let countedCount = 0;

        for (const comp of state.components) {
            const ps = calculateComponentPS(learner, comp);
            result.ps[comp.id] = ps;

            if (!(comp.weight > 0)) continue;
            countedCount++;

            if (ps === null) {
                complete = false;
                continue;
            }

            const ws = round2((ps * comp.weight) / 100);
            result.ws[comp.id] = ws;
            igAccumulator += ws;
        }

        const totalW = weightTotal();
        if (!complete || countedCount === 0 || Math.abs(totalW - 100) > 1e-6) {
            return result;
        }

        result.ig = round2(igAccumulator);
        result.tg = state.transmute === "adjusted" 
            ? transmute(result.ig) 
            : Math.max(60, Math.round(result.ig));

        return result;
    }

    // DOM Elements
    const gridEl = document.getElementById("gradebookGrid");
    const presetSelect = document.getElementById("presetSelect");
    const transmuteSelect = document.getElementById("transmuteSelect");
    const mAssignmentSelect = document.getElementById("mAssignmentSelect");
    const mQuarterSelect = document.getElementById("mQuarterSelect");
    const wTotalChip = document.getElementById("wTotalChip");
    const statsStrip = document.getElementById("statsStrip");
    const noticeBox = document.getElementById("noticeBox");
    const saveGradebookBtn = document.getElementById("saveGradebookBtn");
    const saveBtnText = document.getElementById("saveBtnText");
    const addCompBtn = document.getElementById("addCompBtn");
    const importBtn = document.getElementById("importBtn");
    const importFileInput = document.getElementById("importFileInput");
    const exportXlsxBtn = document.getElementById("exportXlsxBtn");
    const copyCsvBtn = document.getElementById("copyCsvBtn");
    const resetClassBtn = document.getElementById("resetClassBtn");

    // Populate Presets Dropdown
    presetSelect.innerHTML = PRESETS.map(p => 
        `<option value="${p.id}" ${p.id === state.preset ? 'selected' : ''}>${p.label}${p.w ? ' (' + p.w.join('/') + ')' : ''}</option>`
    ).join("");

    transmuteSelect.value = state.transmute;

    // Build Transmutation Reference Table in details
    const ttableDisplay = document.getElementById("transmutationTableDisplay");
    ttableDisplay.innerHTML = TRANS_TABLE.map(([minVal, grade], idx) => {
        const maxVal = idx === 0 ? 100.00 : (TRANS_TABLE[idx - 1][0] - 0.01);
        return `<div class="gb-ttable-row"><span class="num">${minVal.toFixed(2)} – ${maxVal.toFixed(2)}</span><b class="num" style="color:var(--cca-navy);">${grade}</b></div>`;
    }).join("");

    function showNotice(message, type = "warn", duration = 5000) {
        noticeBox.className = `gb-notification-strip show ${type}`;
        noticeBox.innerHTML = `<i data-lucide="${type === 'ok' ? 'check-circle' : 'alert-triangle'}" style="width:16px;height:16px;flex-shrink:0;"></i> <span>${message}</span>`;
        if (window.lucide) lucide.createIcons({ root: noticeBox });
        if (duration > 0) {
            setTimeout(() => {
                noticeBox.classList.remove("show");
            }, duration);
        }
    }

    // Render Table
    function renderGrid() {
        if (!state.components.length) {
            gridEl.innerHTML = `<tbody><tr><td style="padding:40px;color:var(--cca-muted);font-size:0.95rem;">No grading components configured. Click <b>+ Add Component</b> to build your class record.</td></tr></tbody>`;
            updateCalculations();
            return;
        }

        // Header Row 1: Learner | Components | Summary Columns
        let h1 = `<thead><tr><th class="name-col" rowspan="3"><div class="name-col-inner"><span class="learner-name">Enrolled Learner</span><span class="learner-meta">Full Name &amp; LRN</span></div></th>`;
        state.components.forEach((comp, idx) => {
            const compCols = state.cols[comp.id] || [];
            const colSpan = compCols.length + 2; // +2 for PS and WS
            const themeClass = `g-${idx % 5}${comp.weight > 0 ? '' : ' off'}`;

            h1 += `<th class="${themeClass}" colspan="${colSpan}">
                <div class="ghead-controls">
                    <input type="text" data-k="cname" data-comp="${comp.id}" value="${escapeHtml(comp.name)}" placeholder="Component Name" title="Edit Component Name">
                    <span class="pct-badge">
                        <input type="number" min="0" max="100" step="any" data-k="cweight" data-comp="${comp.id}" value="${comp.weight}">%
                    </span>
                    <select data-k="cmode" data-comp="${comp.id}" title="Scoring Style">
                        <option value="sum" ${comp.mode === 'sum' ? 'selected' : ''}>Add up scores (Sum)</option>
                        <option value="share" ${comp.mode === 'share' ? 'selected' : ''}>Combine by share</option>
                    </select>
                    <button type="button" class="add-col-btn" data-act="add-col" data-comp="${comp.id}">+ Column</button>
                    <button type="button" class="del-comp-btn" data-act="del-comp" data-comp="${comp.id}" title="Remove Component">&times;</button>
                </div>
            </th>`;
        });
        h1 += `<th rowspan="3" style="background:#f8fafc;color:var(--cca-navy);min-width:64px;">Initial<br>Grade (IG)</th>
               <th rowspan="3" style="background:#fffde6;color:var(--cca-navy);min-width:68px;">Term<br>Grade (TG)</th>
               <th rowspan="3" style="background:#f8fafc;color:var(--cca-navy);min-width:95px;">DepEd<br>Descriptor</th></tr>`;

        // Header Row 2 & Row 3
        let h2 = `<tr>`;
        let h3 = `<tr>`;
        state.components.forEach((comp, idx) => {
            const compCols = state.cols[comp.id] || [];
            const themeClass = `g-${idx % 5}`;

            compCols.forEach(col => {
                h2 += `<th class="${themeClass}">
                    <div class="colhead-box">
                        <div class="colhead-top">
                            <input type="text" data-k="colname" data-c="${col.id}" value="${escapeHtml(col.name)}" title="Column Title">
                            <button type="button" class="del-col-btn" data-act="del-col" data-comp="${comp.id}" data-c="${col.id}" title="Delete Column">&times;</button>
                        </div>
                    </div>
                </th>`;

                h3 += `<th class="${themeClass}">
                    <div class="colhead-box">
                        <label class="mini-hps-box">HPS <input type="number" min="0" step="any" data-k="hps" data-c="${col.id}" value="${col.hps}"></label>`;
                if (comp.mode === "share") {
                    h3 += `<label class="mini-hps-box">Share <input type="number" min="0" step="any" data-k="share" data-c="${col.id}" value="${col.share ?? 1}"></label>`;
                }
                h3 += `</div></th>`;
            });

            h2 += `<th class="${themeClass}" rowspan="2" title="Percentage Score (PS)" style="font-size:0.75rem;min-width:54px;">PS</th>
                   <th class="${themeClass}" rowspan="2" title="Weighted Score (WS)" style="font-size:0.75rem;min-width:54px;">WS</th>`;
        });
        h2 += `</tr>`;
        h3 += `</tr>`;

        // Table Body
        let body = `<tbody>`;
        state.learners.forEach(learner => {
            body += `<tr data-l="${learner.id}">
                <td class="name-col">
                    <div class="name-col-inner">
                        <span class="learner-name">${escapeHtml(learner.name)}</span>
                        <span class="learner-meta">LRN: ${escapeHtml(learner.lrn || 'N/A')}</span>
                    </div>
                </td>`;

            state.components.forEach(comp => {
                const compCols = state.cols[comp.id] || [];
                compCols.forEach(col => {
                    const scoreVal = learner.scores[col.id];
                    body += `<td>
                        <input type="number" min="0" step="any" data-k="score" data-l="${learner.id}" data-c="${col.id}" value="${isNumeric(scoreVal) ? scoreVal : ''}" placeholder="-">
                    </td>`;
                });

                body += `<td class="num calc-cell" data-ps="${comp.id}">-</td>
                         <td class="num calc-cell" data-ws="${comp.id}">-</td>`;
            });

            body += `<td class="num ig-cell">-</td>
                     <td class="num tg-cell">-</td>
                     <td class="desc-cell"><span class="desc-badge">-</span></td></tr>`;
        });
        body += `</tbody>`;

        gridEl.innerHTML = h1 + h2 + h3 + `</thead>` + body;
        if (window.lucide) lucide.createIcons({ root: gridEl });
        updateCalculations();
    }

    function formatNumber(num) {
        return num === null || num === undefined ? "-" : Number(num).toFixed(2);
    }

    function updateCalculations() {
        let gradedCount = 0;
        let gradeSum = 0;
        let below75Count = 0;
        let highestGrade = null;
        let invalidScoreCount = 0;

        state.learners.forEach(learner => {
            const result = calculateLearner(learner);
            const tr = gridEl.querySelector(`tr[data-l="${learner.id}"]`);
            if (!tr) return;

            // Render PS and WS
            state.components.forEach(comp => {
                const psEl = tr.querySelector(`[data-ps="${comp.id}"]`);
                const wsEl = tr.querySelector(`[data-ws="${comp.id}"]`);
                if (psEl) psEl.textContent = formatNumber(result.ps[comp.id]);
                if (wsEl) wsEl.textContent = formatNumber(result.ws[comp.id]);

                const compCols = state.cols[comp.id] || [];
                compCols.forEach(col => {
                    const inputEl = tr.querySelector(`input[data-c="${col.id}"]`);
                    const val = learner.scores[col.id];
                    const isInvalid = isNumeric(val) && !isValidScore(val, col.hps);
                    if (isInvalid) invalidScoreCount++;
                    if (inputEl) inputEl.classList.toggle("invalid", isInvalid);
                });
            });

            // Initial Grade
            const igEl = tr.querySelector(".ig-cell");
            if (igEl) igEl.textContent = formatNumber(result.ig);

            // Term Grade
            const tgEl = tr.querySelector(".tg-cell");
            if (tgEl) {
                if (result.tg === null) {
                    tgEl.textContent = "-";
                    tgEl.classList.remove("fail");
                } else {
                    tgEl.textContent = result.tg;
                    tgEl.classList.toggle("fail", result.tg < 75);
                }
            }

            // Descriptor Badge
            const descCell = tr.querySelector(".desc-cell");
            if (descCell) {
                if (result.tg === null) {
                    descCell.innerHTML = `<span class="desc-badge" style="background:#f1f5f9;color:var(--cca-muted);">-</span>`;
                } else {
                    const descInfo = getDescriptor(result.tg);
                    descCell.innerHTML = `<span class="desc-badge ${descInfo.css}">${descInfo.label}</span>`;
                }
            }

            if (result.tg !== null) {
                gradedCount++;
                gradeSum += result.tg;
                if (result.tg < 75) below75Count++;
                highestGrade = highestGrade === null ? result.tg : Math.max(highestGrade, result.tg);
            }
        });

        // Total Weights Chip
        const totalW = weightTotal();
        const totalWFormatted = Math.round(totalW * 100) / 100;
        wTotalChip.textContent = `Total ${totalWFormatted}%`;
        const isWeightValid = Math.abs(totalW - 100) < 1e-6;
        wTotalChip.className = `gb-chip ${isWeightValid ? 'ok' : 'bad'}`;

        // Classroom Analytics Strip
        const average = gradedCount ? (gradeSum / gradedCount).toFixed(1) : "-";
        statsStrip.innerHTML = `
            <div class="gb-stat-item"><i data-lucide="users" style="width:14px;height:14px;"></i> Graded: <b>${gradedCount}/${state.learners.length}</b></div>
            <div class="gb-stat-item"><i data-lucide="trending-up" style="width:14px;height:14px;"></i> Class Avg: <b>${average}</b></div>
            <div class="gb-stat-item"><i data-lucide="award" style="width:14px;height:14px;"></i> Highest: <b>${highestGrade ?? "-"}</b></div>
            <div class="gb-stat-item" style="color:${below75Count > 0 ? '#b91c1c' : 'inherit'};"><i data-lucide="alert-circle" style="width:14px;height:14px;"></i> Below 75: <b>${below75Count}</b></div>
        `;
        if (window.lucide) lucide.createIcons({ root: statsStrip });

        // Warning messages
        if (!isWeightValid) {
            showNotice(`Component weights total ${totalWFormatted}%. DepEd rules require weights to sum to exactly 100% before final Term Grades compute.`, "warn", 0);
        } else if (invalidScoreCount > 0) {
            showNotice(`${invalidScoreCount} score${invalidScoreCount > 1 ? 's are' : ' is'} higher than HPS or negative and marked invalid.`, "warn", 0);
        } else {
            noticeBox.classList.remove("show");
        }
    }

    // Helper functions
    function escapeHtml(str) {
        return String(str ?? "").replace(/[&<>"']/g, c => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
        }[c]));
    }

    function findCol(colId) {
        for (const k of Object.keys(state.cols)) {
            const found = state.cols[k].find(c => c.id === colId);
            if (found) return found;
        }
        return null;
    }

    function getComp(compId) {
        return state.components.find(c => c.id === compId);
    }

    function armButton(btn, hasData, callback) {
        if (!hasData || btn.dataset.armed) {
            callback();
            return;
        }
        btn.dataset.armed = "1";
        btn.classList.add("armed");
        const origText = btn.textContent;
        btn.textContent = "Confirm?";
        setTimeout(() => {
            if (btn.isConnected) {
                delete btn.dataset.armed;
                btn.classList.remove("armed");
                btn.textContent = origText;
            }
        }, 3500);
    }

    // Context switching: Assignment & Quarter
    mAssignmentSelect.addEventListener("change", function () {
        const url = new URL(window.location.href);
        url.pathname = `/teacher/grades/${this.value}/encode`;
        url.searchParams.set("quarter", mQuarterSelect.value);
        window.location.href = url.toString();
    });

    mQuarterSelect.addEventListener("change", function () {
        const url = new URL(window.location.href);
        url.searchParams.set("quarter", this.value);
        window.location.href = url.toString();
    });

    // Preset & Transmute change
    presetSelect.addEventListener("change", function () {
        const selected = PRESETS.find(p => p.id === this.value);
        if (!selected) return;
        state.preset = selected.id;
        if (selected.w) {
            state.components.slice(0, 3).forEach((c, idx) => {
                c.weight = selected.w[idx];
            });
        }
        renderGrid();
    });

    transmuteSelect.addEventListener("change", function () {
        state.transmute = this.value;
        updateCalculations();
    });

    // Add Component
    addCompBtn.addEventListener("click", function () {
        const newId = nid("k");
        const comp = { id: newId, name: "New Component", weight: 0, mode: "sum" };
        state.components.push(comp);
        state.cols[newId] = [{ id: nid("c"), name: "Task 1", hps: 20 }];
        state.preset = "custom";
        presetSelect.value = "custom";
        renderGrid();
        const inputEl = gridEl.querySelector(`input[data-k="cname"][data-comp="${newId}"]`);
        if (inputEl) { inputEl.focus(); inputEl.select(); }
    });

    // Reset Class Button
    resetClassBtn.addEventListener("click", function () {
        armButton(this, true, () => {
            state = initializeState();
            renderGrid();
            showNotice("Class record reset to initial defaults.", "ok", 4000);
        });
    });

    // Table Interactions: Input, Change, Keyboard Navigation, Click
    gridEl.addEventListener("input", function (e) {
        const target = e.target;
        const key = target.dataset.k;
        if (!key || key === "cmode") return;

        if (key === "score") {
            const learner = state.learners.find(l => l.id == target.dataset.l);
            if (learner) {
                learner.scores[target.dataset.c] = target.value === "" ? null : Number(target.value);
            }
        } else if (key === "cname") {
            const comp = getComp(target.dataset.comp);
            if (comp) comp.name = target.value;
        } else if (key === "cweight") {
            const comp = getComp(target.dataset.comp);
            if (comp) {
                const val = parseFloat(target.value);
                comp.weight = Number.isFinite(val) && val >= 0 ? val : 0;
                state.preset = "custom";
                presetSelect.value = "custom";
                target.closest("th").classList.toggle("off", !(comp.weight > 0));
            }
        } else if (key === "colname") {
            const col = findCol(target.dataset.c);
            if (col) col.name = target.value;
        } else if (key === "hps") {
            const col = findCol(target.dataset.c);
            if (col) col.hps = target.value === "" ? 0 : Number(target.value);
        } else if (key === "share") {
            const col = findCol(target.dataset.c);
            if (col) col.share = target.value === "" ? 0 : Number(target.value);
        }

        updateCalculations();
    });

    gridEl.addEventListener("change", function (e) {
        if (e.target.dataset.k === "cmode") {
            const comp = getComp(e.target.dataset.comp);
            if (comp) {
                comp.mode = e.target.value;
                if (comp.mode === "share") {
                    const cols = state.cols[comp.id] || [];
                    cols.forEach(c => { if (!(c.share > 0)) c.share = 1; });
                }
                renderGrid();
            }
        }
    });

    // Keyboard Navigation: Enter (down), Shift+Enter (up)
    gridEl.addEventListener("keydown", function (e) {
        if (e.key !== "Enter" || e.target.dataset.k !== "score") return;
        e.preventDefault();

        const currentLearnerId = e.target.dataset.l;
        const currentColId = e.target.dataset.c;
        const currentIndex = state.learners.findIndex(l => l.id == currentLearnerId);
        const targetIndex = currentIndex + (e.shiftKey ? -1 : 1);

        if (targetIndex >= 0 && targetIndex < state.learners.length) {
            const targetLearner = state.learners[targetIndex];
            const nextInput = gridEl.querySelector(`input[data-k="score"][data-l="${targetLearner.id}"][data-c="${currentColId}"]`);
            if (nextInput) {
                nextInput.focus();
                nextInput.select();
            }
        }
    });

    // Grid Click Actions: Add Column, Delete Column, Delete Component
    gridEl.addEventListener("click", function (e) {
        const btn = e.target.closest("button[data-act]");
        if (!btn) return;
        const act = btn.dataset.act;

        if (act === "add-col") {
            const comp = getComp(btn.dataset.comp);
            const compCols = state.cols[comp.id] || (state.cols[comp.id] = []);
            const num = compCols.length + 1;
            const newCol = comp.mode === "share"
                ? { id: nid("c"), name: "Exam " + num, hps: 50, share: 20 }
                : { id: nid("c"), name: "Task " + num, hps: 20 };
            compCols.push(newCol);
            renderGrid();
            const inputEl = gridEl.querySelector(`input[data-k="colname"][data-c="${newCol.id}"]`);
            if (inputEl) { inputEl.focus(); inputEl.select(); }
        } else if (act === "del-col") {
            const compId = btn.dataset.comp;
            const colId = btn.dataset.c;
            const hasScores = state.learners.some(l => isNumeric(l.scores[colId]));
            armButton(btn, hasScores, () => {
                state.cols[compId] = state.cols[compId].filter(c => c.id !== colId);
                state.learners.forEach(l => delete l.scores[colId]);
                renderGrid();
            });
        } else if (act === "del-comp") {
            const compId = btn.dataset.comp;
            const compCols = state.cols[compId] || [];
            const hasScores = compCols.some(c => state.learners.some(l => isNumeric(l.scores[c.id])));
            armButton(btn, hasScores, () => {
                compCols.forEach(c => {
                    state.learners.forEach(l => delete l.scores[c.id]);
                });
                delete state.cols[compId];
                state.components = state.components.filter(c => c.id !== compId);
                state.preset = "custom";
                presetSelect.value = "custom";
                renderGrid();
            });
        }
    });

    // Save Official Grades & Class Record
    saveGradebookBtn.addEventListener("click", async function () {
        const totalW = weightTotal();
        if (Math.abs(totalW - 100) > 1e-6) {
            showNotice("Cannot save: Component weights must sum to exactly 100% before finalizing official DepEd grades.", "err", 6000);
            return;
        }

        saveGradebookBtn.disabled = true;
        saveBtnText.innerHTML = `<span class="spinner-border-sm"></span> Saving...`;

        // Package components with their columns
        const componentsPayload = state.components.map(comp => ({
            id: comp.id,
            name: comp.name,
            weight: comp.weight,
            mode: comp.mode,
            columns: state.cols[comp.id] || []
        }));

        // Package student scores
        const scoresPayload = {};
        const termGradesPayload = {};

        state.learners.forEach(learner => {
            scoresPayload[learner.id] = learner.scores;
            const res = calculateLearner(learner);
            if (res.tg !== null) {
                termGradesPayload[learner.id] = res.tg;
            }
        });

        try {
            const response = await fetch(DATA.saveUrl, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": DATA.csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    quarter: DATA.quarter,
                    preset: state.preset,
                    transmute: state.transmute,
                    components: componentsPayload,
                    scores: scoresPayload,
                    term_grades: termGradesPayload
                })
            });

            const result = await response.json();
            if (response.ok && result.success) {
                showNotice(`Class record breakdown saved & ${result.synced_count ?? 0} official term grades synchronized to SF9 report cards!`, "ok", 6000);
            } else {
                throw new Error(result.message || "Failed to save class record.");
            }
        } catch (err) {
            showNotice("Error saving grades: " + (err.message || "Network error. Please try again."), "err", 7000);
        } finally {
            saveGradebookBtn.disabled = false;
            saveBtnText.textContent = "Save Official Grades";
        }
    });

    // Import / Export Engine
    function buildExportGrid() {
        const scoreCols = [];
        state.components.forEach(comp => {
            (state.cols[comp.id] || []).forEach(col => {
                scoreCols.push({ comp, col });
            });
        });

        const rowType = ["Type"];
        const rowComp = ["Component"];
        const rowWeight = ["Weight %"];
        const rowMode = ["Mode"];
        const rowCol = ["Column"];
        const rowHps = ["HPS"];
        const rowShare = ["Share"];

        const pushMeta = (t, comp, w, m, colName, hps, s) => {
            rowType.push(t);
            rowComp.push(comp);
            rowWeight.push(w);
            rowMode.push(m);
            rowCol.push(colName);
            rowHps.push(hps);
            rowShare.push(s);
        };

        scoreCols.forEach(({ comp, col }) => {
            pushMeta("score", comp.name, comp.weight, comp.mode, col.name, col.hps, comp.mode === "share" ? col.share : "");
        });

        state.components.forEach(comp => {
            pushMeta("ps", comp.name, comp.weight, "", "Percentage Score", "", "");
            pushMeta("ws", comp.name, comp.weight, "", "Weighted Score", "", "");
        });

        pushMeta("ig", "", "", "", "Initial Grade", "", "");
        pushMeta("tg", "", "", "", "Term Grade", "", "");
        pushMeta("desc", "", "", "", "Descriptor", "", "");

        const aoa = [
            ["Learning Area", DATA.subjectName],
            ["Grade Level", DATA.gradeLevel],
            ["Term", "Term " + DATA.quarter],
            ["School Year", DATA.schoolYearName],
            ["Conversion", state.transmute],
            [],
            rowType,
            rowComp,
            rowWeight,
            rowMode,
            rowCol,
            rowHps,
            rowShare,
            ["Learner"]
        ];

        state.learners.forEach(learner => {
            const res = calculateLearner(learner);
            const row = [learner.name];

            scoreCols.forEach(({ col }) => {
                const val = learner.scores[col.id];
                row.push(isNumeric(val) ? Number(val) : "");
            });

            state.components.forEach(comp => {
                row.push(res.ps[comp.id] ?? "", res.ws[comp.id] ?? "");
            });

            const desc = res.tg !== null ? getDescriptor(res.tg).label : "";
            row.push(res.ig ?? "", res.tg ?? "", desc);
            aoa.push(row);
        });

        return aoa;
    }

    function csvFromAoa(aoa) {
        const quote = (val) => {
            const str = val === null || val === undefined ? "" : String(val);
            return /[",\n\r]/.test(str) ? '"' + str.replace(/"/g, '""') + '"' : str;
        };
        return aoa.map(row => row.map(quote).join(",")).join("\r\n");
    }

    function triggerDownload(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    const filenameBase = () => `ClassRecord_${DATA.subjectName}_${DATA.gradeLevel}_Term${DATA.quarter}`.replace(/[^\w\-]+/g, "_");

    exportXlsxBtn.addEventListener("click", function () {
        if (typeof XLSX === "undefined") {
            showNotice("XLSX generator did not load. Please check your internet connection.", "err");
            return;
        }
        try {
            const aoa = buildExportGrid();
            const ws = XLSX.utils.aoa_to_sheet(aoa);
            ws["!cols"] = aoa.reduce((acc, row) => {
                row.forEach((_, idx) => { acc[idx] = acc[idx] || { wch: 12 }; });
                return acc;
            }, []);
            ws["!cols"][0] = { wch: 28 };

            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Class Record");
            const wbout = XLSX.write(wb, { bookType: "xlsx", type: "array" });
            const blob = new Blob([wbout], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
            triggerDownload(blob, filenameBase() + ".xlsx");
            showNotice("Spreadsheet exported successfully!", "ok");
        } catch (err) {
            showNotice("Export failed: " + err.message, "err");
        }
    });

    copyCsvBtn.addEventListener("click", async function () {
        const aoa = buildExportGrid();
        const csvText = csvFromAoa(aoa);
        try {
            await navigator.clipboard.writeText(csvText);
            showNotice("CSV copied to clipboard!", "ok");
        } catch (err) {
            const ta = document.createElement("textarea");
            ta.value = csvText;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand("copy");
            ta.remove();
            showNotice("CSV copied to clipboard!", "ok");
        }
    });

    importBtn.addEventListener("click", function () {
        if (typeof XLSX === "undefined") {
            showNotice("Spreadsheet reader did not load.", "err");
            return;
        }
        importFileInput.click();
    });

    importFileInput.addEventListener("change", async function (e) {
        const file = e.target.files && e.target.files[0];
        e.target.value = "";
        if (!file) return;

        try {
            const buffer = await file.arrayBuffer();
            const wb = XLSX.read(buffer, { type: "array" });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const aoa = XLSX.utils.sheet_to_json(ws, { header: 1, defval: "", raw: true });

            const parsed = parseImportedGrid(aoa);
            state.components = parsed.components;
            state.cols = parsed.cols;
            state.preset = "custom";
            presetSelect.value = "custom";

            // Map imported scores to existing enrolled learners by matching names
            parsed.learners.forEach(impL => {
                const match = state.learners.find(l => 
                    l.name.toLowerCase().trim() === impL.name.toLowerCase().trim() ||
                    (l.lrn && impL.name.includes(l.lrn))
                );
                if (match) {
                    match.scores = impL.scores;
                }
            });

            renderGrid();
            showNotice(`Imported ${parsed.components.length} components from ${file.name} successfully!`, "ok", 6000);
        } catch (err) {
            showNotice("Import failed: " + err.message, "err", 8000);
        }
    });

    function parseImportedGrid(aoa) {
        const labelAt = (r) => String((aoa[r] && aoa[r][0]) ?? "").trim().toLowerCase();
        const findRow = (lbl) => aoa.findIndex((_, idx) => labelAt(idx) === lbl);
        const cellVal = (r, c) => (aoa[r] && aoa[r][c] !== undefined && aoa[r][c] !== null ? aoa[r][c] : "");

        const rType = findRow("type");
        const rComp = findRow("component");
        const rWeight = findRow("weight %");
        const rMode = findRow("mode");
        const rCol = findRow("column");
        const rHps = findRow("hps");
        const rShare = findRow("share");
        const rLearner = findRow("learner");

        if (rType < 0 || rComp < 0 || rWeight < 0 || rCol < 0 || rHps < 0 || rLearner < 0) {
            throw new Error("Missing mandatory header rows (Type, Component, Weight %, Column, HPS, Learner). Please export a template first to verify format.");
        }

        const maxColLen = Math.max(...aoa.map(r => r ? r.length : 0));
        const components = [];
        const cols = {};
        const colMap = {};
        let lastComp = null;

        for (let j = 1; j < maxColLen; j++) {
            if (String(cellVal(rType, j)).trim().toLowerCase() !== "score") continue;

            const cname = String(cellVal(rComp, j)).trim() || "Component";
            const colName = String(cellVal(rCol, j)).trim() || ("Column " + j);
            const hps = Number(cellVal(rHps, j));
            if (!(hps > 0)) throw new Error(`Invalid HPS for column "${colName}". Must be greater than 0.`);

            if (!lastComp || lastComp.name !== cname) {
                const w = Number(String(cellVal(rWeight, j)).replace("%", ""));
                const modeVal = rMode >= 0 && String(cellVal(rMode, j)).trim().toLowerCase().startsWith("share") ? "share" : "sum";
                lastComp = {
                    id: nid("k"),
                    name: cname,
                    weight: Number.isFinite(w) && w >= 0 ? w : 0,
                    mode: modeVal
                };
                components.push(lastComp);
                cols[lastComp.id] = [];
            }

            const colObj = { id: nid("c"), name: colName, hps: hps };
            if (lastComp.mode === "share") {
                const s = rShare >= 0 ? Number(cellVal(rShare, j)) : 1;
                colObj.share = s > 0 ? s : 1;
            }
            cols[lastComp.id].push(colObj);
            colMap[j] = colObj;
        }

        const importedLearners = [];
        for (let i = rLearner + 1; i < aoa.length; i++) {
            const name = String(cellVal(i, 0)).trim();
            if (!name) continue;
            const scores = {};
            for (const j of Object.keys(colMap)) {
                const val = cellVal(i, Number(j));
                scores[colMap[j].id] = isNumeric(val) ? Number(val) : null;
            }
            importedLearners.push({ name: name, scores: scores });
        }

        return { components, cols, learners: importedLearners };
    }

    // Initial render
    renderGrid();
});
</script>
@endsection
