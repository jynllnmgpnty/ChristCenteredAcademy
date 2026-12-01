@extends('layouts.dashboard')

@section('title', 'Grade Management & SF9 Console')
@section('page_title', 'Grade Management & SF9 Console')

@section('content')
@php
    $gradeLevel = $selectedGradeLevel;
    $subjectName = optional($selectedAssignment?->subject)->name ?? 'All Subjects';
    $schoolYearName = optional($selectedAssignment?->schoolYear)->name ?? 'Current SY';
    $isKinder = in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true);

    $ratingFor = function ($average) {
        if ($average === null) return '-';
        if ($average >= 90) return 'Outstanding (O)';
        if ($average >= 85) return 'Very Satisfactory (VS)';
        if ($average >= 80) return 'Satisfactory (S)';
        if ($average >= 75) return 'Fairly Satisfactory (FS)';
        return 'Did Not Meet Expectations (DNME)';
    };

    // Prepare JSON payload for the interactive Gradebook Engine
    $preparedStudents = $allStudents->map(function($st) {
        $mi = $st->middle_name ? ' ' . mb_substr($st->middle_name, 0, 1) . '.' : '';
        return [
            'id' => $st->id,
            'lrn' => $st->lrn ?: 'N/A',
            'name' => $st->last_name . ', ' . $st->first_name . $mi,
            'gender' => $st->gender ?: '',
        ];
    })->values()->all();

    $preparedTermGrades = [];
    $allTermsGrades = [];
    foreach ($allStudents as $st) {
        $studentGrades = $existingGrades->get($st->id, collect());
        $allTermsGrades[$st->id] = [
            1 => ($g1 = $studentGrades->firstWhere('quarter', 1)) && $g1->grade_value !== null ? (float)$g1->grade_value : null,
            2 => ($g2 = $studentGrades->firstWhere('quarter', 2)) && $g2->grade_value !== null ? (float)$g2->grade_value : null,
            3 => ($g3 = $studentGrades->firstWhere('quarter', 3)) && $g3->grade_value !== null ? (float)$g3->grade_value : null,
        ];
        if (isset($allTermsGrades[$st->id][$selectedQuarter]) && $allTermsGrades[$st->id][$selectedQuarter] !== null) {
            $preparedTermGrades[(string)$st->id] = $allTermsGrades[$st->id][$selectedQuarter];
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
    /* CCA System Color Tokens & Console Styles */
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

    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--cca-navy);
        font-weight: 700;
        font-size: 0.86rem;
        text-decoration: none;
        padding: 8px 16px;
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 10px;
        margin-bottom: 18px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(7, 9, 90, 0.04);
    }
    .portal-back-btn:hover {
        background: var(--cca-navy);
        color: #ffffff;
        border-color: var(--cca-navy);
        transform: translateX(-3px);
    }

    .unified-console-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* Master Console Header */
    .console-header-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid var(--cca-border);
        padding: 22px 26px;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
    }

    .console-title-group {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .console-icon-badge {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--cca-navy), var(--cca-navy-light));
        color: var(--cca-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 14px rgba(7, 9, 90, 0.15);
        flex-shrink: 0;
    }

    .console-title-text h1 {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--cca-navy);
        line-height: 1.25;
        letter-spacing: -0.01em;
    }

    .console-title-text p {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: var(--cca-muted);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .cca-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        background: var(--cca-navy-subtle);
        color: var(--cca-navy);
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.78rem;
    }

    /* View Switcher Tabs */
    .view-mode-tabs {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        padding: 5px;
        border-radius: 12px;
        border: 1px solid var(--cca-border);
    }

    .view-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 18px;
        border-radius: 9px;
        font-size: 0.88rem;
        font-weight: 700;
        cursor: pointer;
        border: none;
        background: transparent;
        color: var(--cca-muted);
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .view-tab-btn:hover {
        color: var(--cca-navy);
    }

    .view-tab-btn.active {
        background: #ffffff;
        color: var(--cca-navy);
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.08);
    }

    /* Global Context Selectors Bar */
    .console-meta-bar {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 18px 22px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
    }

    .console-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .console-field label {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        color: var(--cca-muted);
    }

    .console-select {
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.88rem;
        color: var(--cca-ink);
        font-weight: 600;
        width: 100%;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .console-select:focus {
        border-color: var(--cca-navy);
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }

    .console-field-hint {
        font-size: 0.74rem;
        color: var(--cca-muted);
    }

    /* Content Views */
    .view-container {
        display: none;
        flex-direction: column;
        gap: 20px;
    }
    .view-container.active-view {
        display: flex;
    }

    /* Gradebook Toolbar & Table Styles */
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
    .gb-chip.ok { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .gb-chip.bad { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

    .gb-toolbar-btns {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .cca-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        border: 1px solid transparent;
        white-space: nowrap;
    }
    .cca-btn-outline {
        background: #ffffff;
        border-color: var(--cca-border);
        color: var(--cca-navy);
    }
    .cca-btn-outline:hover {
        background: var(--cca-navy-subtle);
        border-color: var(--cca-navy);
    }
    .cca-btn-gold {
        background: var(--cca-gold);
        color: var(--cca-navy);
        border-color: #f0cf13;
        font-weight: 700;
        box-shadow: 0 3px 8px rgba(255, 222, 27, 0.35);
    }
    .cca-btn-gold:hover {
        background: var(--cca-gold-hover);
    }

    .gb-notification-strip {
        font-size: 0.84rem;
        padding: 10px 16px;
        border-radius: 10px;
        display: none;
        align-items: center;
        gap: 10px;
    }
    .gb-notification-strip.show { display: flex; }
    .gb-notification-strip.warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .gb-notification-strip.err { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .gb-notification-strip.ok { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }

    /* Interactive Class Record Spreadsheet */
    .gb-grid-scroll-box {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        overflow-x: auto;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        max-height: 72vh;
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
    .gb-table th:last-child, .gb-table td:last-child { border-right: none; }
    .gb-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        font-weight: 700;
        color: var(--cca-navy);
        background: #f8fafc;
    }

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
    thead th.name-col { z-index: 30; background: #f8fafc; }
    .name-col-inner { display: flex; flex-direction: column; gap: 2px; padding: 4px 6px; }
    .learner-name { font-weight: 700; color: var(--cca-navy); font-size: 0.85rem; }
    .learner-meta { font-size: 0.72rem; color: var(--cca-muted); }

    .g-0 { background: var(--gb-g0) !important; color: var(--gb-g0-text); }
    .g-1 { background: var(--gb-g1) !important; color: var(--gb-g1-text); }
    .g-2 { background: var(--gb-g2) !important; color: var(--gb-g2-text); }
    .g-3 { background: var(--gb-g3) !important; color: var(--gb-g3-text); }
    .g-4 { background: var(--gb-g4) !important; color: var(--gb-g4-text); }
    .g-0.off, .g-1.off, .g-2.off, .g-3.off, .g-4.off { background: #f1f5f9 !important; opacity: 0.65; }

    .ghead-controls { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; text-align: left; padding: 4px 2px; }
    .ghead-controls input[data-k="cname"] { font-weight: 700; width: 170px; font-size: 0.85rem; border: 1px solid rgba(0,0,0,0.15); border-radius: 6px; padding: 4px 8px; background: #ffffff; }
    .pct-badge { display: inline-flex; align-items: center; gap: 3px; font-weight: 700; background: rgba(255,255,255,0.85); padding: 2px 6px; border-radius: 6px; border: 1px solid rgba(0,0,0,0.1); }
    .pct-badge input { width: 46px; text-align: right; font-family: var(--font-num); border: 1px solid rgba(0,0,0,0.2); border-radius: 4px; padding: 2px 4px; }
    .ghead-controls select { font-size: 0.78rem; padding: 4px 6px; border-radius: 6px; background: #ffffff; border: 1px solid rgba(0,0,0,0.15); }
    .add-col-btn { padding: 3px 8px; font-size: 0.76rem; font-weight: 700; background: #ffffff; border: 1px solid rgba(0,0,0,0.2); border-radius: 6px; cursor: pointer; color: var(--cca-navy); }
    .del-comp-btn { border: none; background: transparent; color: var(--cca-muted); font-size: 1.1rem; font-weight: bold; cursor: pointer; padding: 2px 6px; border-radius: 4px; }
    .del-comp-btn.armed { background: #fee2e2; color: #b91c1c; }

    .colhead-box { display: flex; flex-direction: column; gap: 4px; align-items: stretch; min-width: 90px; }
    .colhead-top { display: flex; align-items: center; gap: 4px; }
    .colhead-top input[type="text"] { width: 100%; font-size: 0.78rem; font-weight: 600; text-align: center; padding: 3px 4px; border: 1px solid rgba(0,0,0,0.15); border-radius: 4px; background: #ffffff; }
    .del-col-btn { border: none; background: transparent; color: var(--cca-muted); cursor: pointer; padding: 0 4px; font-size: 0.95rem; }
    .del-col-btn.armed { background: #fee2e2; color: #b91c1c; border-radius: 4px; }
    .mini-hps-box { display: flex; align-items: center; gap: 4px; justify-content: center; font-size: 0.72rem; font-weight: 600; color: var(--cca-muted); }
    .mini-hps-box input { width: 52px; font-family: var(--font-num); font-size: 0.78rem; text-align: center; padding: 2px 4px; border: 1px solid rgba(0,0,0,0.18); border-radius: 4px; background: #ffffff; }

    td input[data-k="score"] {
        width: 64px; text-align: center; font-family: var(--font-num); padding: 5px 6px; border: 1px solid var(--cca-border); border-radius: 6px; font-size: 0.86rem; font-weight: 500; background: #ffffff;
    }
    td input[data-k="score"]:focus { border-color: var(--cca-navy); box-shadow: 0 0 0 2px rgba(7, 9, 90, 0.15); outline: none; }
    td input[data-k="score"].invalid { border-color: #ef4444 !important; background: #fef2f2 !important; color: #b91c1c !important; }

    .num { font-family: var(--font-num); font-variant-numeric: tabular-nums; }
    .calc-cell { font-size: 0.8rem; color: var(--cca-muted); font-weight: 500; min-width: 54px; }
    .ig-cell { font-weight: 700; color: var(--cca-navy); font-size: 0.88rem; background: #fafafa; min-width: 60px; }
    .tg-cell { font-weight: 800; font-size: 1.02rem; color: var(--cca-navy); background: #fffde6; min-width: 64px; }
    .tg-cell.fail { color: #dc2626 !important; background: #fee2e2 !important; }
    .desc-badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 0.74rem; font-weight: 700; text-align: center; min-width: 90px; }
    .desc-advancing { background: #dcfce7; color: #166534; }
    .desc-benchmarking { background: #e0e7ff; color: #3730a3; }
    .desc-connecting { background: #fef9c3; color: #854d0e; }
    .desc-developing { background: #ffedd5; color: #9a3412; }
    .desc-emerging { background: #fee2e2; color: #991b1b; }

    /* SF9 Master Sheet Summary Styling */
    .sf9-panel-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 20px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
    }

    .sf9-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .sf9-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .sf9-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--cca-border);
        border-radius: 12px;
    }

    .sf9-master-table {
        width: 100%;
        min-width: 960px;
        border-collapse: collapse;
        font-size: 0.88rem;
    }

    .sf9-master-table th, .sf9-master-table td {
        border-right: 1px solid #f1f5f9;
        border-bottom: 1px solid #f1f5f9;
        padding: 12px 16px;
        vertical-align: middle;
        text-align: center;
    }
    .sf9-master-table th:last-child, .sf9-master-table td:last-child { border-right: none; }
    .sf9-master-table thead th {
        background: #f8fafc;
        color: var(--cca-navy);
        font-weight: 800;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .sf9-master-table thead th:nth-child(2), .sf9-master-table tbody td:nth-child(2) {
        text-align: left;
    }

    .term-jump-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 6px;
        font-family: var(--font-num);
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        background: #f8fafc;
        border: 1px solid var(--cca-border);
        color: var(--cca-navy);
        transition: all 0.15s;
    }
    .term-jump-chip:hover {
        background: var(--cca-gold-subtle);
        border-color: var(--cca-gold);
    }
    .term-jump-chip.has-grade {
        background: #f0fdf4;
        color: #166534;
        border-color: #bbf7d0;
    }
    .term-jump-chip.has-grade.fail {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }

    /* SF9 Direct Spreadsheet Encoding Inputs */
    .sf9-grade-input {
        width: 62px;
        padding: 5px 4px;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        font-family: var(--font-num, inherit);
        font-size: 0.92rem;
        font-weight: 700;
        text-align: center;
        color: var(--cca-navy);
        background: #ffffff;
        transition: all 0.15s ease-in-out;
    }
    .sf9-grade-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        background: #f8faff;
    }
    .sf9-grade-input.is-pass {
        background: #f0fdf4;
        border-color: #86efac;
        color: #15803d;
    }
    .sf9-grade-input.is-fail {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #b91c1c;
    }
    .sf9-final-direct-input {
        width: 68px;
        padding: 5px 4px;
        border: 2px solid #f59e0b;
        border-radius: 6px;
        font-family: var(--font-num, inherit);
        font-size: 0.92rem;
        font-weight: 800;
        text-align: center;
        color: #92400e;
        background: #fffbeb;
        transition: all 0.15s ease-in-out;
    }
    .sf9-final-direct-input:focus {
        outline: none;
        border-color: #d97706;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        background: #ffffff;
    }
    .sf9-kinder-select {
        width: 84px;
        padding: 4px 4px;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--cca-navy);
        background: #ffffff;
        transition: all 0.15s;
    }
    .sf9-kinder-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }
    .sf9-term-cell-inner {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }
    .sf9-mini-jump-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        border-radius: 4px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #94a3b8;
        cursor: pointer;
        padding: 0;
        transition: all 0.15s;
    }
    .sf9-mini-jump-btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #2563eb;
    }
    .sf9-final-cell-inner {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
    }
    .sf9-save-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 700;
        background: #f1f5f9;
        color: #64748b;
        transition: all 0.2s ease;
        border: 1px solid #e2e8f0;
    }
    .sf9-save-status-pill.unsaved {
        background: #fef3c7;
        color: #b45309;
        border-color: #fde68a;
    }
    .sf9-save-status-pill.saved {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }
    .sf9-save-status-pill.saving {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .sf9-hint-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.74rem;
        color: var(--cca-muted);
        background: #f8fafc;
        padding: 5px 9px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    .sf9-mobile-input {
        width: 100%;
        max-width: 70px;
        padding: 6px 4px;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        font-family: var(--font-num, inherit);
        font-size: 0.9rem;
        font-weight: 700;
        text-align: center;
        color: var(--cca-navy);
        background: #ffffff;
    }
    .sf9-mobile-input:focus {
        outline: none;
        border-color: #2563eb;
        background: #f8faff;
    }
    .sf9-mobile-final-input {
        width: 100%;
        max-width: 75px;
        padding: 5px 4px;
        border: 2px solid #f59e0b;
        border-radius: 6px;
        font-family: var(--font-num, inherit);
        font-size: 0.9rem;
        font-weight: 800;
        text-align: center;
        color: #92400e;
        background: #fffbeb;
    }

    .batch-upload-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 700;
        background: var(--cca-navy);
        color: #ffffff;
        cursor: pointer;
        border: none;
        transition: all 0.2s;
    }
    .batch-upload-btn:hover {
        background: var(--cca-navy-light);
    }

    /* Reference Drawer */
    .gb-reference-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 22px 26px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
    }
    .gb-ref-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 24px;
    }
    .gb-ref-box h3 {
        margin: 0 0 10px;
        font-size: 0.92rem;
        font-weight: 800;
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

    .spinner-border-sm {
        display: inline-block;
        width: 1rem;
        height: 1rem;
        border: 0.15em solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spin-sm .75s linear infinite;
    }
    @keyframes spin-sm { to { transform: rotate(360deg); } }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .console-header-card { flex-direction: column; align-items: stretch; }
        .view-mode-tabs { width: 100%; justify-content: center; }
        .view-tab-btn { flex: 1; justify-content: center; }
    }
</style>

<div class="unified-console-wrap">

    <a href="{{ route('teacher.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Dashboard
    </a>

    <!-- 1. Master Console Header with View Switcher Tabs -->
    <div class="console-header-card">
        <div class="console-title-group">
            <div class="console-icon-badge">
                <i data-lucide="calculator" style="width:28px;height:28px;"></i>
            </div>
            <div class="console-title-text">
                <h1>Grade Management &amp; SF9 Console</h1>
                <p>
                    <span class="cca-badge-pill"><i data-lucide="graduation-cap" style="width:13px;height:13px;"></i> {{ $gradeLevel }}</span>
                    <span class="cca-badge-pill"><i data-lucide="book-open" style="width:13px;height:13px;"></i> {{ $subjectName }}</span>
                    <span class="cca-badge-pill"><i data-lucide="calendar" style="width:13px;height:13px;"></i> {{ $schoolYearName }}</span>
                    <span>• Integrated Term Gradebook &amp; Form 138 Master Sheets</span>
                </p>
            </div>
        </div>

        <!-- Integrated View Mode Switcher -->
        <div class="view-mode-tabs" role="tablist">
            <button type="button" class="view-tab-btn {{ $activeTab === 'gradebook' ? 'active' : '' }}" id="tabBtnGradebook" data-target="view-gradebook">
                <i data-lucide="calculator" style="width:16px;height:16px;"></i>
                Term Gradebook
            </button>
            <button type="button" class="view-tab-btn {{ $activeTab === 'sf9' ? 'active' : '' }}" id="tabBtnSF9" data-target="view-sf9">
                <i data-lucide="file-spreadsheet" style="width:16px;height:16px;"></i>
                <span>SF9 Master Sheet (3 Terms)</span>
                <span id="liveSyncPill" style="display:inline-flex;align-items:center;gap:3px;font-size:0.68rem;padding:1px 6px;border-radius:99px;background:#dcfce7;color:#15803d;font-weight:800;border:1px solid #bbf7d0;">● Live Sync</span>
            </button>
        </div>
    </div>

    <!-- 2. Global Context Selectors Bar -->
    <div class="console-meta-bar">
        <div class="console-field">
            <label>Subject Assignment</label>
            <select id="assignmentSelector" class="console-select">
                @foreach($assignments as $ta)
                    <option value="{{ $ta->id }}" {{ optional($selectedAssignment)->id === $ta->id ? 'selected' : '' }}>
                        {{ optional($ta->subject)->name ?? 'Subject' }} ({{ $ta->grade_level ?: optional($ta->subject)->grade_level }})
                    </option>
                @endforeach
            </select>
            <span class="console-field-hint">Select the subject section you teach</span>
        </div>

        <div class="console-field">
            <label>Grading Term</label>
            <select id="quarterSelector" class="console-select">
                <option value="1" {{ $selectedQuarter === 1 ? 'selected' : '' }}>Term 1 (First Quarter)</option>
                <option value="2" {{ $selectedQuarter === 2 ? 'selected' : '' }}>Term 2 (Second Quarter)</option>
                <option value="3" {{ $selectedQuarter === 3 ? 'selected' : '' }}>Term 3 (Third Quarter)</option>
            </select>
            <span class="console-field-hint">Term for interactive class record encoding</span>
        </div>

        <div class="console-field" id="presetField">
            <label>Weight Preset</label>
            <select id="presetSelect" class="console-select">
                <!-- Populated dynamically via JS -->
            </select>
            <span class="console-field-hint">Standard DepEd assessment percentage weights</span>
        </div>

        <div class="console-field" id="transmuteField">
            <label>Conversion Method</label>
            <select id="transmuteSelect" class="console-select">
                <option value="adjusted">Adjusted Transmutation (DepEd Order 015, s. 2026)</option>
                <option value="none">Zero-Based / Raw Rounded (No Transmutation)</option>
            </select>
            <span class="console-field-hint">Lowest reported grade mark is 60</span>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- VIEW 1: INTERACTIVE TERM GRADEBOOK (DETAILED CLASS RECORD)                -->
    <!-- ========================================================================= -->
    <div id="view-gradebook" class="view-container {{ $activeTab === 'gradebook' ? 'active-view' : '' }}">

        <!-- Gradebook Action & Stats Toolbar -->
        <div class="gb-toolbar-card">
            <div class="gb-stats-strip" id="statsStrip">
                <!-- Populated live via JS -->
            </div>

            <div class="gb-toolbar-btns">
                <button type="button" id="addCompBtn" class="cca-btn cca-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                    <i data-lucide="plus" style="width:14px;height:14px;"></i> Add Component
                </button>
                <span class="gb-chip ok" id="wTotalChip">Total 100%</span>

                <div style="height:20px;width:1px;background:var(--cca-border);margin:0 4px;"></div>

                <button type="button" id="importBtn" class="cca-btn cca-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                    <i data-lucide="upload" style="width:14px;height:14px;"></i> Import Sheet
                </button>
                <button type="button" id="exportXlsxBtn" class="cca-btn cca-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                    <i data-lucide="file-spreadsheet" style="width:14px;height:14px;"></i> Export XLSX
                </button>
                <button type="button" id="copyCsvBtn" class="cca-btn cca-btn-outline" style="font-size:0.8rem;padding:6px 12px;">
                    <i data-lucide="copy" style="width:14px;height:14px;"></i> Copy CSV
                </button>
                <button type="button" id="resetClassBtn" class="cca-btn cca-btn-outline" style="font-size:0.8rem;padding:6px 12px;color:#dc2626;">
                    <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i> Reset
                </button>
                <button type="button" id="saveGradebookBtn" class="cca-btn cca-btn-gold">
                    <i data-lucide="save" style="width:16px;height:16px;"></i>
                    <span id="saveBtnText">Save Official Grades</span>
                </button>

                <!-- Hidden file input for import -->
                <input type="file" id="importFileInput" accept=".xlsx,.xls,.csv" style="display:none;">
            </div>
        </div>

        <!-- Status & Notifications Strip -->
        <div id="noticeBox" class="gb-notification-strip"></div>

        <!-- Interactive Spreadsheet Table -->
        <div class="gb-grid-scroll-box">
            <table id="gradebookGrid" class="gb-table">
                <!-- Dynamically constructed by Gradebook Engine -->
            </table>
        </div>

        <!-- DepEd Reference Drawer -->
        <div class="gb-reference-card">
            <div class="gb-ref-grid">
                <div class="gb-ref-box">
                    <h3><i data-lucide="help-circle" style="width:16px;height:16px;vertical-align:-2px;color:var(--cca-navy);"></i> DepEd Computation Formula</h3>
                    <ol>
                        <li><strong>Percentage Score (PS)</strong>: Raw score sum &divide; Total HPS &times; 100.</li>
                        <li><strong>Weighted Score (WS)</strong>: PS &times; Component Weight % (rounded to 2 decimals).</li>
                        <li><strong>Initial Grade (IG)</strong>: Sum of all Weighted Scores.</li>
                        <li><strong>Term Grade (TG)</strong>: Transmuted via DepEd Order No. 015, s. 2026 adjusted scale.</li>
                    </ol>
                </div>
                <div class="gb-ref-box">
                    <h3><i data-lucide="info" style="width:16px;height:16px;vertical-align:-2px;color:var(--cca-navy);"></i> Keyboard &amp; Scoring Guidance</h3>
                    <ul>
                        <li><kbd style="background:#f1f5f9;border:1px solid #cbd5e1;padding:1px 5px;border-radius:4px;font-family:var(--font-num);">Enter</kbd> moves cursor down to the same column for the next learner; <kbd style="background:#f1f5f9;border:1px solid #cbd5e1;padding:1px 5px;border-radius:4px;font-family:var(--font-num);">Shift + Enter</kbd> moves up.</li>
                        <li>Click <em>Save Official Grades</em> to store the detailed breakdown and commit marks to SF9 report cards and parent portals.</li>
                    </ul>
                </div>
            </div>

            <details style="margin-top:18px;border-top:1px solid var(--cca-border);padding-top:14px;">
                <summary style="cursor:pointer;font-weight:700;color:var(--cca-navy);font-size:0.86rem;">
                    <i data-lucide="table" style="width:15px;height:15px;vertical-align:-2px;"></i> View DepEd Order No. 015, s. 2026 Adjusted Transmutation Scale (41 Tiers)
                </summary>
                <div class="gb-ttable-grid" id="transmutationTableDisplay"></div>
            </details>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- VIEW 2: SF9 FORM 138 MASTER SHEET (THREE-TERM SUMMARY)                    -->
    <!-- ========================================================================= -->
    <div id="view-sf9" class="view-container {{ $activeTab === 'sf9' ? 'active-view' : '' }}">

        <section class="sf9-panel-card">
            <div class="sf9-toolbar">
                <div>
                    <h2 style="margin:0 0 4px;font-size:1.15rem;font-weight:800;color:var(--cca-navy);">SF9 Form 138 Consolidated Roster</h2>
                    <p style="margin:0;font-size:0.84rem;color:var(--cca-muted);">Consolidated 3-quarter view with automatic DepEd running averages and descriptors. Click any term badge to edit raw components.</p>
                </div>

                <div class="sf9-actions" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    @if($selectedAssignment)
                        <span id="sf9SaveStatusPill" class="sf9-save-status-pill saved">
                            <i data-lucide="check" style="width:13px;height:13px;color:#16a34a;"></i>
                            <span id="sf9SaveStatusText">All grades saved</span>
                        </span>

                        <button type="button" id="btnSaveConsolidatedSF9" class="cca-btn cca-btn-gold" style="display:inline-flex;align-items:center;gap:6px;font-weight:700;padding:8px 16px;">
                            <i data-lucide="save" style="width:15px;height:15px;"></i>
                            <span id="btnSaveConsolidatedSF9Text">Save Consolidated Grades</span>
                        </button>

                        <span class="sf9-hint-pill" title="Fast spreadsheet navigation">
                            <i data-lucide="keyboard" style="width:13px;height:13px;"></i>
                            Enter / &darr; navigates &bull; Ctrl+S saves
                        </span>

                        <a href="{{ route('teacher.grades.exportTemplate', $selectedAssignment) }}" class="cca-btn cca-btn-outline">
                            <i data-lucide="download" style="width:15px;height:15px;color:#b45309;"></i>
                            Download SF9 Template
                        </a>
                        <form method="POST" action="{{ route('teacher.grades.import', $selectedAssignment) }}" enctype="multipart/form-data" style="margin:0;">
                            @csrf
                            <label for="sf9_csv_file" class="batch-upload-btn">
                                <i data-lucide="cloud-upload" style="width:15px;height:15px;color:#ffde1b;"></i>
                                Batch Upload CSV
                            </label>
                            <input id="sf9_csv_file" type="file" name="csv_file" accept=".csv,text/csv,.xlsx,.xls" onchange="this.form.submit()" style="display:none;">
                        </form>
                    @endif
                </div>
            </div>

            <div class="sf9-table-wrap">
                <div class="desktop-table-view">
                    <table class="sf9-master-table">
                        <thead>
                            <tr>
                                <th style="width:45px;">#</th>
                                <th style="width:230px;">Student Name</th>
                                <th style="width:140px;">Subject</th>
                                <th style="width:115px;">1st Term</th>
                                <th style="width:115px;">2nd Term</th>
                                <th style="width:115px;">3rd Term</th>
                                <th style="width:160px;">Final Rating<br><small>(DepEd Average)</small></th>
                                <th style="width:180px;">Descriptor / Status<br><small>(DepEd Order)</small></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allStudents as $student)
                                @php
                                    $terms = $allTermsGrades[$student->id] ?? [1 => null, 2 => null, 3 => null];
                                    $filledGrades = collect($terms)->filter(fn ($g) => $g !== null);

                                    $formatTermVal = function ($val) use ($isKinder) {
                                        if ($val === null) return '-';
                                        if ($isKinder) {
                                            if ($val == 3.00) return 'Consistent (CO)';
                                            if ($val == 2.00) return 'Developing (DV)';
                                            if ($val == 1.00) return 'Beginning (BG)';
                                            return (string)$val;
                                        }
                                        return number_format($val, 0);
                                    };

                                    if ($isKinder) {
                                        $finalVal = $filledGrades->last();
                                        $finalDisplay = $finalVal ? $formatTermVal($finalVal) : '-';
                                        $statusDesc = $finalVal ? ($finalVal >= 2.00 ? 'Meeting Milestones' : 'Developing Milestones') : '-';
                                        $statusColor = $finalVal >= 2.00 ? '#07095a' : '#b45309';
                                    } else {
                                        if ($filledGrades->count() === 3) {
                                            $average = round($filledGrades->avg(), 2);
                                            $finalDisplay = number_format($average, 2);
                                            $statusDesc = $ratingFor($average);
                                            $statusColor = $average >= 75 ? '#07095a' : '#cf0707';
                                        } elseif ($filledGrades->count() > 0) {
                                            $runningAvg = round($filledGrades->avg(), 2);
                                            $finalDisplay = number_format($runningAvg, 2) . ' <small style="color:#64748b;font-weight:700;">(T' . $filledGrades->keys()->max() . ' Running)</small>';
                                            $statusDesc = $ratingFor($runningAvg);
                                            $statusColor = $runningAvg >= 75 ? '#07095a' : '#cf0707';
                                        } else {
                                            $finalDisplay = '-';
                                            $statusDesc = '-';
                                            $statusColor = '#94a3b8';
                                        }
                                    }
                                @endphp
                                <tr data-sf9-student="{{ $student->id }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div style="font-weight:700;color:var(--cca-navy);">{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}</div>
                                        <small style="color:var(--cca-muted);">LRN: {{ $student->lrn ?: 'N/A' }}</small>
                                    </td>
                                    <td>
                                        <span style="font-weight:700;color:var(--cca-navy);">{{ $subjectName }}</span>
                                    </td>
                                    @for($t = 1; $t <= 3; $t++)
                                        @php
                                            $val = $terms[$t] ?? null;
                                            $hasGrade = $val !== null;
                                            $isFail = $hasGrade && !$isKinder && $val < 75;
                                        @endphp
                                        <td data-sf9-term="{{ $t }}">
                                            <div class="sf9-term-cell-inner">
                                                @if($isKinder)
                                                    <select class="sf9-grade-input sf9-kinder-select" data-student-id="{{ $student->id }}" data-term="{{ $t }}">
                                                        <option value="">—</option>
                                                        <option value="3" {{ ($val == 3.00 || $val === 'CO') ? 'selected' : '' }}>CO</option>
                                                        <option value="2" {{ ($val == 2.00 || $val === 'DV') ? 'selected' : '' }}>DV</option>
                                                        <option value="1" {{ ($val == 1.00 || $val === 'BG') ? 'selected' : '' }}>BG</option>
                                                    </select>
                                                @else
                                                    <input type="number" 
                                                           class="sf9-grade-input sf9-desktop-input {{ $hasGrade ? ($isFail ? 'is-fail' : 'is-pass') : '' }}" 
                                                           data-student-id="{{ $student->id }}" 
                                                           data-term="{{ $t }}" 
                                                           min="60" 
                                                           max="100" 
                                                           step="1" 
                                                           value="{{ $val !== null ? number_format($val, 0) : '' }}" 
                                                           placeholder="—"
                                                           title="Term {{ $t }} Grade for {{ $student->first_name }}">
                                                @endif
                                                <button type="button" class="sf9-mini-jump-btn" onclick="jumpToTerm({{ $t }})" title="Open detailed Term {{ $t }} Gradebook">
                                                    <i data-lucide="external-link" style="width:11px;height:11px;"></i>
                                                </button>
                                            </div>
                                        </td>
                                    @endfor
                                    <td data-sf9-final>
                                        <div class="sf9-final-cell-inner">
                                            @if($isKinder)
                                                <select class="sf9-final-direct-input sf9-kinder-select" data-student-id="{{ $student->id }}" title="Direct Final Rating (Auto-fills all 3 terms)">
                                                    <option value="">(Set Final)</option>
                                                    <option value="3" {{ ($finalVal == 3.00) ? 'selected' : '' }}>CO (Consistent)</option>
                                                    <option value="2" {{ ($finalVal == 2.00) ? 'selected' : '' }}>DV (Developing)</option>
                                                    <option value="1" {{ ($finalVal == 1.00) ? 'selected' : '' }}>BG (Beginning)</option>
                                                </select>
                                            @else
                                                <input type="number" 
                                                       class="sf9-final-direct-input" 
                                                       data-student-id="{{ $student->id }}" 
                                                       min="60" 
                                                       max="100" 
                                                       step="1" 
                                                       placeholder="Final" 
                                                       value="{{ $filledGrades->count() === 3 ? number_format(round($filledGrades->avg(), 0), 0) : '' }}" 
                                                       title="Direct Final Grade (Type here to auto-fill all 3 terms)">
                                            @endif
                                            <div class="sf9-final-computed-badge" data-sf9-computed="{{ $student->id }}" style="font-size:0.75rem;font-weight:700;color:{{ $statusColor }};">
                                                Avg: <span class="badge-val">{!! $finalDisplay !!}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-sf9-desc>
                                        <span class="sf9-desc-text" style="font-weight:700;color:{{ $statusColor }};">
                                            {{ $statusDesc }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="padding:32px;color:var(--cca-muted);">
                                        No enrolled students found for {{ $gradeLevel }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view" style="padding:12px;">
                    @forelse($allStudents as $student)
                        @php
                            $terms = $allTermsGrades[$student->id] ?? [1 => null, 2 => null, 3 => null];
                            $filledGrades = collect($terms)->filter(fn ($g) => $g !== null);

                            if ($filledGrades->count() > 0) {
                                $runningAvg = round($filledGrades->avg(), 2);
                                $finalDisplay = number_format($runningAvg, 2);
                                $statusDesc = $ratingFor($runningAvg);
                                $statusColor = $runningAvg >= 75 ? '#07095a' : '#cf0707';
                            } else {
                                $finalDisplay = '-';
                                $statusDesc = '-';
                                $statusColor = '#94a3b8';
                            }
                        @endphp
                        <div class="portal-card-record" data-sf9-card-student="{{ $student->id }}" style="margin-bottom:12px;border-left:3px solid {{ $statusColor }};">
                            <div class="portal-card-header" style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:8px;">
                                <div style="min-width:0;flex:1;">
                                    <div style="font-weight:800;color:var(--cca-navy);font-size:0.95rem;">#{{ $loop->iteration }} {{ $student->last_name }}, {{ $student->first_name }}</div>
                                    <span style="font-size:0.75rem;color:var(--cca-muted);font-weight:600;">{{ $subjectName }}</span>
                                </div>
                                <div style="text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:3px;">
                                    @if(!$isKinder)
                                        <input type="number" class="sf9-mobile-final-input" data-student-id="{{ $student->id }}" min="60" max="100" step="1" placeholder="Final" value="{{ $filledGrades->count() === 3 ? number_format(round($filledGrades->avg(), 0), 0) : '' }}" title="Direct Final Grade">
                                    @endif
                                    <div style="font-weight:900;color:{{ $statusColor }};font-size:1.05rem;" data-sf9-card-final>{!! $finalDisplay !!}</div>
                                    <div style="font-size:0.72rem;font-weight:700;color:{{ $statusColor }};" data-sf9-card-desc>{{ $statusDesc }}</div>
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:6px;background:#f8fafc;padding:8px;border-radius:8px;text-align:center;">
                                @for($t = 1; $t <= 3; $t++)
                                    <div>
                                        <div style="font-size:0.68rem;color:var(--cca-muted);font-weight:700;margin-bottom:3px;">Term {{ $t }}</div>
                                        @if($isKinder)
                                            <select class="sf9-mobile-input sf9-kinder-select" data-student-id="{{ $student->id }}" data-term="{{ $t }}">
                                                <option value="">-</option>
                                                <option value="3" {{ (($terms[$t] ?? null) == 3.00) ? 'selected' : '' }}>CO</option>
                                                <option value="2" {{ (($terms[$t] ?? null) == 2.00) ? 'selected' : '' }}>DV</option>
                                                <option value="1" {{ (($terms[$t] ?? null) == 1.00) ? 'selected' : '' }}>BG</option>
                                            </select>
                                        @else
                                            <input type="number" class="sf9-mobile-input" data-student-id="{{ $student->id }}" data-term="{{ $t }}" min="60" max="100" step="1" value="{{ ($terms[$t] ?? null) !== null ? number_format($terms[$t], 0) : '' }}" placeholder="—">
                                        @endif
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:24px 16px;color:var(--cca-muted);">
                            No enrolled students found.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- SF9 Summary Count Footer -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:18px;font-size:0.84rem;color:var(--cca-muted);flex-wrap:wrap;gap:12px;">
                <div>Showing {{ $allStudents->count() }} enrolled learners in this class</div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="font-size:0.78rem;color:var(--cca-navy);font-weight:700;"><i data-lucide="check-circle" style="width:14px;height:14px;vertical-align:-2px;color:#15803d;"></i> Real-Time Roster Synchronization Active</span>
                </div>
            </div>
        </section>

    </div>

</div>

<!-- Pass Initial Backend Server State to Client Engine -->
<script>
    window.CCA_GRADEBOOK_DATA = {
        assignmentId: {{ (int)optional($selectedAssignment)->id }},
        quarter: {{ (int)$selectedQuarter }},
        gradeLevel: {!! json_encode($gradeLevel) !!},
        isKinder: {!! json_encode($isKinder) !!},
        subjectName: {!! json_encode($subjectName) !!},
        schoolYearName: {!! json_encode($schoolYearName) !!},
        defaultPreset: {!! json_encode($defaultPreset) !!},
        saveUrl: {!! json_encode($selectedAssignment ? route('teacher.grades.saveClassRecord', $selectedAssignment) : '') !!},
        storeMatrixUrl: {!! json_encode($selectedAssignment ? route('teacher.grades.store', $selectedAssignment) : '') !!},
        csrfToken: {!! json_encode(csrf_token()) !!},
        students: {!! json_encode($preparedStudents) !!},
        savedRecord: {!! json_encode($savedRecord) !!},
        existingTermGrades: {!! json_encode($preparedTermGrades) !!},
        allTermsGrades: {!! json_encode($allTermsGrades) !!}
    };

    function jumpToTerm(termNum) {
        const d = window.CCA_GRADEBOOK_DATA;
        if (d && termNum === d.quarter) {
            const tabBtn = document.getElementById("tabBtnGradebook");
            if (tabBtn) tabBtn.click();
            return;
        }
        const url = new URL(window.location.href);
        url.searchParams.set("quarter", termNum);
        url.searchParams.set("tab", "gradebook");
        window.location.href = url.toString();
    }
</script>

<!-- Integrated Gradebook & SF9 Console Engine -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const DATA = window.CCA_GRADEBOOK_DATA;

    // 1. Tab Switching (Term Gradebook <-> SF9 Master Sheet)
    const tabBtns = document.querySelectorAll(".view-tab-btn");
    const viewContainers = document.querySelectorAll(".view-container");

    tabBtns.forEach(btn => {
        btn.addEventListener("click", function () {
            const targetId = this.dataset.target;
            tabBtns.forEach(b => b.classList.remove("active"));
            viewContainers.forEach(v => v.classList.remove("active-view"));

            this.classList.add("active");
            const targetEl = document.getElementById(targetId);
            if (targetEl) targetEl.classList.add("active-view");

            // Update URL without full reload
            const tabName = targetId === "view-sf9" ? "sf9" : "gradebook";
            const url = new URL(window.location.href);
            url.searchParams.set("tab", tabName);
            window.history.replaceState({}, "", url.toString());

            // Re-render icons if needed
            if (window.lucide) lucide.createIcons();
        });
    });

    // 2. Global Selectors Navigation
    const assignmentSelector = document.getElementById("assignmentSelector");
    const quarterSelector = document.getElementById("quarterSelector");

    if (assignmentSelector) {
        assignmentSelector.addEventListener("change", function () {
            const url = new URL(window.location.href);
            url.searchParams.set("assignment_id", this.value);
            url.searchParams.set("quarter", quarterSelector ? quarterSelector.value : 1);
            window.location.href = url.toString();
        });
    }

    if (quarterSelector) {
        quarterSelector.addEventListener("change", function () {
            const url = new URL(window.location.href);
            url.searchParams.set("quarter", this.value);
            window.location.href = url.toString();
        });
    }

    if (!DATA.assignmentId) return;

    // 3. DepEd Order No. 015, s. 2026 Transmutation Table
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

    function initializeState() {
        if (DATA.savedRecord && DATA.savedRecord.components && DATA.savedRecord.components.length > 0) {
            const comps = DATA.savedRecord.components;
            const cols = {};
            comps.forEach(c => { cols[c.id] = c.columns || []; });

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

    let state = initializeState();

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

    if (presetSelect) {
        presetSelect.innerHTML = PRESETS.map(p => 
            `<option value="${p.id}" ${p.id === state.preset ? 'selected' : ''}>${p.label}${p.w ? ' (' + p.w.join('/') + ')' : ''}</option>`
        ).join("");

        presetSelect.addEventListener("change", function () {
            const selected = PRESETS.find(p => p.id === this.value);
            if (!selected) return;
            state.preset = selected.id;
            if (selected.w) {
                state.components.slice(0, 3).forEach((c, idx) => { c.weight = selected.w[idx]; });
            }
            renderGrid();
        });
    }

    if (transmuteSelect) {
        transmuteSelect.value = state.transmute;
        transmuteSelect.addEventListener("change", function () {
            state.transmute = this.value;
            updateCalculations();
        });
    }

    const ttableDisplay = document.getElementById("transmutationTableDisplay");
    if (ttableDisplay) {
        ttableDisplay.innerHTML = TRANS_TABLE.map(([minVal, grade], idx) => {
            const maxVal = idx === 0 ? 100.00 : (TRANS_TABLE[idx - 1][0] - 0.01);
            return `<div class="gb-ttable-row"><span class="num">${minVal.toFixed(2)} – ${maxVal.toFixed(2)}</span><b class="num" style="color:var(--cca-navy);">${grade}</b></div>`;
        }).join("");
    }

    function showNotice(message, type = "warn", duration = 5000) {
        if (!noticeBox) return;
        noticeBox.className = `gb-notification-strip show ${type}`;
        noticeBox.innerHTML = `<i data-lucide="${type === 'ok' ? 'check-circle' : 'alert-triangle'}" style="width:16px;height:16px;flex-shrink:0;"></i> <span>${message}</span>`;
        if (window.lucide) lucide.createIcons({ root: noticeBox });
        if (duration > 0) {
            setTimeout(() => { noticeBox.classList.remove("show"); }, duration);
        }
    }

    function renderGrid() {
        if (!gridEl) return;
        if (!state.components.length) {
            gridEl.innerHTML = `<tbody><tr><td style="padding:40px;color:var(--cca-muted);font-size:0.95rem;">No grading components configured. Click <b>+ Add Component</b> to build your class record.</td></tr></tbody>`;
            updateCalculations();
            return;
        }

        let h1 = `<thead><tr><th class="name-col" rowspan="3"><div class="name-col-inner"><span class="learner-name">Enrolled Learner</span><span class="learner-meta">Full Name &amp; LRN</span></div></th>`;
        state.components.forEach((comp, idx) => {
            const compCols = state.cols[comp.id] || [];
            const colSpan = compCols.length + 2;
            const themeClass = `g-${idx % 5}${comp.weight > 0 ? '' : ' off'}`;

            h1 += `<th class="${themeClass}" colspan="${colSpan}">
                <div class="ghead-controls">
                    <input type="text" data-k="cname" data-comp="${comp.id}" value="${escapeHtml(comp.name)}" placeholder="Component Name">
                    <span class="pct-badge">
                        <input type="number" min="0" max="100" step="any" data-k="cweight" data-comp="${comp.id}" value="${comp.weight}">%
                    </span>
                    <select data-k="cmode" data-comp="${comp.id}">
                        <option value="sum" ${comp.mode === 'sum' ? 'selected' : ''}>Sum</option>
                        <option value="share" ${comp.mode === 'share' ? 'selected' : ''}>Share</option>
                    </select>
                    <button type="button" class="add-col-btn" data-act="add-col" data-comp="${comp.id}">+ Col</button>
                    <button type="button" class="del-comp-btn" data-act="del-comp" data-comp="${comp.id}">&times;</button>
                </div>
            </th>`;
        });
        h1 += `<th rowspan="3" style="background:#f8fafc;color:var(--cca-navy);min-width:64px;">Initial<br>Grade (IG)</th>
               <th rowspan="3" style="background:#fffde6;color:var(--cca-navy);min-width:68px;">Term<br>Grade (TG)</th>
               <th rowspan="3" style="background:#f8fafc;color:var(--cca-navy);min-width:95px;">DepEd<br>Descriptor</th></tr>`;

        let h2 = `<tr>`;
        let h3 = `<tr>`;
        state.components.forEach((comp, idx) => {
            const compCols = state.cols[comp.id] || [];
            const themeClass = `g-${idx % 5}`;

            compCols.forEach(col => {
                h2 += `<th class="${themeClass}">
                    <div class="colhead-box">
                        <div class="colhead-top">
                            <input type="text" data-k="colname" data-c="${col.id}" value="${escapeHtml(col.name)}">
                            <button type="button" class="del-col-btn" data-act="del-col" data-comp="${comp.id}" data-c="${col.id}">&times;</button>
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

            h2 += `<th class="${themeClass}" rowspan="2">PS</th><th class="${themeClass}" rowspan="2">WS</th>`;
        });
        h2 += `</tr>`;
        h3 += `</tr>`;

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

    let allTermsGrades = DATA.allTermsGrades || {};

    function getRatingFor(average, isKinder) {
        if (average === null || average === undefined) return '-';
        if (isKinder) {
            if (average >= 3.0) return 'Consistent (CO)';
            if (average >= 2.0) return 'Developing (DV)';
            if (average >= 1.0) return 'Beginning (BG)';
            return String(average);
        }
        if (average >= 90) return 'Outstanding (O)';
        if (average >= 85) return 'Very Satisfactory (VS)';
        if (average >= 80) return 'Satisfactory (S)';
        if (average >= 75) return 'Fairly Satisfactory (FS)';
        return 'Did Not Meet Expectations (DNME)';
    }

    function updateSF9RowLive(studentId, terms, activeEl) {
        const isKinder = DATA.isKinder;
        const sf9Row = document.querySelector(`tr[data-sf9-student="${studentId}"]`);
        const sf9Card = document.querySelector(`div[data-sf9-card-student="${studentId}"]`);

        const t1 = terms[1];
        const t2 = terms[2];
        const t3 = terms[3];

        const filled = [t1, t2, t3].filter(v => v !== null && v !== undefined && isNumeric(v)).map(Number);
        const count = filled.length;

        let finalDisplay = '-';
        let statusDesc = '-';
        let statusColor = '#94a3b8';
        let computedFinalNum = null;

        if (isKinder) {
            const lastVal = filled.length > 0 ? filled[filled.length - 1] : null;
            if (lastVal !== null) {
                let label = String(lastVal);
                if (lastVal == 3.0) label = 'Consistent (CO)';
                else if (lastVal == 2.0) label = 'Developing (DV)';
                else if (lastVal == 1.0) label = 'Beginning (BG)';
                finalDisplay = label;
                computedFinalNum = lastVal;
                statusDesc = lastVal >= 2.0 ? 'Meeting Milestones' : 'Developing Milestones';
                statusColor = lastVal >= 2.0 ? '#07095a' : '#b45309';
            }
        } else {
            if (count === 3) {
                const avg = round2((t1 + t2 + t3) / 3);
                finalDisplay = avg.toFixed(2);
                computedFinalNum = Math.round(avg);
                statusDesc = getRatingFor(avg, false);
                statusColor = avg >= 75 ? '#07095a' : '#cf0707';
            } else if (count > 0) {
                const sum = filled.reduce((a, b) => a + b, 0);
                const runningAvg = round2(sum / count);
                let maxTermFilled = 1;
                if (t3 !== null && t3 !== undefined) maxTermFilled = 3;
                else if (t2 !== null && t2 !== undefined) maxTermFilled = 2;
                finalDisplay = `${runningAvg.toFixed(2)} <small style="color:#64748b;font-weight:700;">(T${maxTermFilled} Running)</small>`;
                computedFinalNum = Math.round(runningAvg);
                statusDesc = getRatingFor(runningAvg, false);
                statusColor = runningAvg >= 75 ? '#07095a' : '#cf0707';
            }
        }

        if (sf9Row) {
            for (let t = 1; t <= 3; t++) {
                const input = sf9Row.querySelector(`.sf9-grade-input[data-term="${t}"]`);
                if (input) {
                    const val = terms[t];
                    if (input !== activeEl) {
                        input.value = val !== null && val !== undefined ? (isKinder ? String(val) : Number(val).toFixed(0)) : '';
                    }
                    if (!isKinder && isNumeric(val)) {
                        const numVal = Number(val);
                        input.classList.toggle('is-pass', numVal >= 75);
                        input.classList.toggle('is-fail', numVal < 75);
                    } else {
                        input.classList.remove('is-pass', 'is-fail');
                    }
                }
            }

            const finalInp = sf9Row.querySelector(`.sf9-final-direct-input`);
            if (finalInp && finalInp !== activeEl) {
                if (isKinder) {
                    finalInp.value = computedFinalNum !== null ? String(computedFinalNum) : '';
                } else {
                    finalInp.value = count === 3 && computedFinalNum !== null ? String(computedFinalNum) : '';
                }
            }

            const badgeVal = sf9Row.querySelector(`[data-sf9-computed] .badge-val`);
            const badgeContainer = sf9Row.querySelector(`[data-sf9-computed]`);
            if (badgeVal) {
                badgeVal.innerHTML = finalDisplay;
            }
            if (badgeContainer) {
                badgeContainer.style.color = statusColor;
            }

            const descEl = sf9Row.querySelector(`[data-sf9-desc] .sf9-desc-text`);
            if (descEl) {
                descEl.innerHTML = statusDesc;
                descEl.style.color = statusColor;
            }
        }

        if (sf9Card) {
            sf9Card.style.borderLeftColor = statusColor;
            const cardFinal = sf9Card.querySelector(`[data-sf9-card-final]`);
            if (cardFinal) {
                cardFinal.style.color = statusColor;
                cardFinal.innerHTML = finalDisplay;
            }
            const cardDesc = sf9Card.querySelector(`[data-sf9-card-desc]`);
            if (cardDesc) {
                cardDesc.style.color = statusColor;
                cardDesc.textContent = statusDesc;
            }

            const mobileFinalInp = sf9Card.querySelector(`.sf9-mobile-final-input`);
            if (mobileFinalInp && mobileFinalInp !== activeEl) {
                mobileFinalInp.value = count === 3 && computedFinalNum !== null ? String(computedFinalNum) : '';
            }

            for (let t = 1; t <= 3; t++) {
                const termInput = sf9Card.querySelector(`.sf9-mobile-input[data-term="${t}"]`);
                if (termInput && termInput !== activeEl) {
                    const val = terms[t];
                    termInput.value = val !== null && val !== undefined ? (isKinder ? String(val) : Number(val).toFixed(0)) : '';
                }
            }
        }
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
            const tr = gridEl ? gridEl.querySelector(`tr[data-l="${learner.id}"]`) : null;
            if (!tr) return;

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

            const igEl = tr.querySelector(".ig-cell");
            if (igEl) igEl.textContent = formatNumber(result.ig);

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

            // LIVE REAL-TIME CONNECTION TO SF9 FORM 138 CONSOLIDATED ROSTER
            if (!allTermsGrades[learner.id]) {
                allTermsGrades[learner.id] = { 1: null, 2: null, 3: null };
            }
            allTermsGrades[learner.id][DATA.quarter] = result.tg;
            updateSF9RowLive(learner.id, allTermsGrades[learner.id]);
        });

        const totalW = weightTotal();
        const totalWFormatted = Math.round(totalW * 100) / 100;
        if (wTotalChip) {
            wTotalChip.textContent = `Total ${totalWFormatted}%`;
            const isWeightValid = Math.abs(totalW - 100) < 1e-6;
            wTotalChip.className = `gb-chip ${isWeightValid ? 'ok' : 'bad'}`;
        }

        if (statsStrip) {
            const average = gradedCount ? (gradeSum / gradedCount).toFixed(1) : "-";
            statsStrip.innerHTML = `
                <div class="gb-stat-item"><i data-lucide="users" style="width:14px;height:14px;"></i> Graded: <b>${gradedCount}/${state.learners.length}</b></div>
                <div class="gb-stat-item"><i data-lucide="trending-up" style="width:14px;height:14px;"></i> Class Avg: <b>${average}</b></div>
                <div class="gb-stat-item"><i data-lucide="award" style="width:14px;height:14px;"></i> Highest: <b>${highestGrade ?? "-"}</b></div>
                <div class="gb-stat-item" style="color:${below75Count > 0 ? '#b91c1c' : 'inherit'};"><i data-lucide="alert-circle" style="width:14px;height:14px;"></i> Below 75: <b>${below75Count}</b></div>
            `;
            if (window.lucide) lucide.createIcons({ root: statsStrip });
        }
    }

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

    if (addCompBtn) {
        addCompBtn.addEventListener("click", function () {
            const newId = nid("k");
            const comp = { id: newId, name: "New Component", weight: 0, mode: "sum" };
            state.components.push(comp);
            state.cols[newId] = [{ id: nid("c"), name: "Task 1", hps: 20 }];
            state.preset = "custom";
            if (presetSelect) presetSelect.value = "custom";
            renderGrid();
        });
    }

    if (resetClassBtn) {
        resetClassBtn.addEventListener("click", function () {
            armButton(this, true, () => {
                state = initializeState();
                renderGrid();
                showNotice("Class record reset to initial defaults.", "ok", 4000);
            });
        });
    }

    if (gridEl) {
        gridEl.addEventListener("input", function (e) {
            const target = e.target;
            const key = target.dataset.k;
            if (!key || key === "cmode") return;

            if (key === "score") {
                const learner = state.learners.find(l => l.id == target.dataset.l);
                if (learner) learner.scores[target.dataset.c] = target.value === "" ? null : Number(target.value);
            } else if (key === "cname") {
                const comp = getComp(target.dataset.comp);
                if (comp) comp.name = target.value;
            } else if (key === "cweight") {
                const comp = getComp(target.dataset.comp);
                if (comp) {
                    const val = parseFloat(target.value);
                    comp.weight = Number.isFinite(val) && val >= 0 ? val : 0;
                    state.preset = "custom";
                    if (presetSelect) presetSelect.value = "custom";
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
                if (nextInput) { nextInput.focus(); nextInput.select(); }
            }
        });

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
                    compCols.forEach(c => { state.learners.forEach(l => delete l.scores[c.id]); });
                    delete state.cols[compId];
                    state.components = state.components.filter(c => c.id !== compId);
                    state.preset = "custom";
                    if (presetSelect) presetSelect.value = "custom";
                    renderGrid();
                });
            }
        });
    }

    if (saveGradebookBtn) {
        saveGradebookBtn.addEventListener("click", async function () {
            const totalW = weightTotal();
            if (Math.abs(totalW - 100) > 1e-6) {
                showNotice("Cannot save: Component weights must sum to exactly 100% before finalizing official DepEd grades.", "err", 6000);
                return;
            }

            saveGradebookBtn.disabled = true;
            saveBtnText.innerHTML = `<span class="spinner-border-sm"></span> Saving...`;

            const componentsPayload = state.components.map(comp => ({
                id: comp.id,
                name: comp.name,
                weight: comp.weight,
                mode: comp.mode,
                columns: state.cols[comp.id] || []
            }));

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
                    const pill = document.getElementById("liveSyncPill");
                    if (pill) {
                        pill.style.background = "#86efac";
                        pill.textContent = "✓ Saved & Synced";
                        setTimeout(() => {
                            pill.style.background = "#dcfce7";
                            pill.textContent = "● Live Sync";
                        }, 4000);
                    }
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
    }

    // Export & Import Handlers
    function buildExportGrid() {
        const scoreCols = [];
        state.components.forEach(comp => {
            (state.cols[comp.id] || []).forEach(col => { scoreCols.push({ comp, col }); });
        });

        const rowType = ["Type"];
        const rowComp = ["Component"];
        const rowWeight = ["Weight %"];
        const rowMode = ["Mode"];
        const rowCol = ["Column"];
        const rowHps = ["HPS"];
        const rowShare = ["Share"];

        const pushMeta = (t, comp, w, m, colName, hps, s) => {
            rowType.push(t); rowComp.push(comp); rowWeight.push(w); rowMode.push(m);
            rowCol.push(colName); rowHps.push(hps); rowShare.push(s);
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
            rowType, rowComp, rowWeight, rowMode, rowCol, rowHps, rowShare,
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

    if (exportXlsxBtn) {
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
    }

    if (copyCsvBtn) {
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
    }

    if (importBtn && importFileInput) {
        importBtn.addEventListener("click", () => {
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
                if (presetSelect) presetSelect.value = "custom";

                parsed.learners.forEach(impL => {
                    const match = state.learners.find(l => 
                        l.name.toLowerCase().trim() === impL.name.toLowerCase().trim() ||
                        (l.lrn && impL.name.includes(l.lrn))
                    );
                    if (match) match.scores = impL.scores;
                });

                renderGrid();
                showNotice(`Imported ${parsed.components.length} components from ${file.name} successfully!`, "ok", 6000);
            } catch (err) {
                showNotice("Import failed: " + err.message, "err", 8000);
            }
        });
    }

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
            throw new Error("Missing header rows (Type, Component, Weight %, Column, HPS, Learner).");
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
            if (!(hps > 0)) throw new Error(`Invalid HPS for column "${colName}".`);

            if (!lastComp || lastComp.name !== cname) {
                const w = Number(String(cellVal(rWeight, j)).replace("%", ""));
                const modeVal = rMode >= 0 && String(cellVal(rMode, j)).trim().toLowerCase().startsWith("share") ? "share" : "sum";
                lastComp = { id: nid("k"), name: cname, weight: Number.isFinite(w) && w >= 0 ? w : 0, mode: modeVal };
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

    // =========================================================================
    // SF9 CONSOLIDATED ROSTER SPREADSHEET INTERACTIONS & SAVING
    // =========================================================================
    const sf9SaveStatusPill = document.getElementById("sf9SaveStatusPill");
    const btnSaveConsolidatedSF9 = document.getElementById("btnSaveConsolidatedSF9");
    const btnSaveConsolidatedSF9Text = document.getElementById("btnSaveConsolidatedSF9Text");
    let sf9HasUnsavedChanges = false;

    function markSF9Unsaved(isUnsaved) {
        sf9HasUnsavedChanges = isUnsaved;
        if (!sf9SaveStatusPill) return;

        if (isUnsaved) {
            sf9SaveStatusPill.className = "sf9-save-status-pill unsaved";
            sf9SaveStatusPill.innerHTML = '<i data-lucide="circle-alert" style="width:13px;height:13px;color:#d97706;"></i> <span>Unsaved changes</span>';
        } else {
            sf9SaveStatusPill.className = "sf9-save-status-pill saved";
            sf9SaveStatusPill.innerHTML = '<i data-lucide="check" style="width:13px;height:13px;color:#16a34a;"></i> <span>All grades saved</span>';
        }
        if (window.lucide) lucide.createIcons({ root: sf9SaveStatusPill });
    }

    window.addEventListener("beforeunload", function (e) {
        if (sf9HasUnsavedChanges) {
            e.preventDefault();
            e.returnValue = "You have unsaved consolidated grade changes. Are you sure you want to leave?";
            return e.returnValue;
        }
    });

    // 1. Term Grade Direct Input Listeners (Desktop & Mobile)
    document.addEventListener("input", function (e) {
        const target = e.target;
        const isDesktopTerm = target.classList.contains("sf9-grade-input");
        const isMobileTerm = target.classList.contains("sf9-mobile-input");
        if (!isDesktopTerm && !isMobileTerm) return;

        const studentId = target.dataset.studentId;
        const term = parseInt(target.dataset.term, 10);
        if (!studentId || !term) return;

        const val = target.value.trim();

        if (!allTermsGrades[studentId]) {
            allTermsGrades[studentId] = { 1: null, 2: null, 3: null };
        }

        if (DATA.isKinder) {
            allTermsGrades[studentId][term] = val !== '' ? val : null;
        } else {
            allTermsGrades[studentId][term] = isNumeric(val) ? Number(val) : null;
        }

        updateSF9RowLive(studentId, allTermsGrades[studentId], target);
        markSF9Unsaved(true);
    });

    // 2. Direct Final Grade Input Listeners (Manual input without term gradebook)
    document.addEventListener("input", function (e) {
        const target = e.target;
        const isDesktopFinal = target.classList.contains("sf9-final-direct-input");
        const isMobileFinal = target.classList.contains("sf9-mobile-final-input");
        if (!isDesktopFinal && !isMobileFinal) return;

        const studentId = target.dataset.studentId;
        if (!studentId) return;

        const val = target.value.trim();

        if (!allTermsGrades[studentId]) {
            allTermsGrades[studentId] = { 1: null, 2: null, 3: null };
        }

        if (val === '') {
            updateSF9RowLive(studentId, allTermsGrades[studentId], target);
            return;
        }

        let gradeVal = null;
        if (DATA.isKinder) {
            gradeVal = val;
        } else {
            if (isNumeric(val)) {
                const num = Number(val);
                if (num >= 60 && num <= 100) {
                    gradeVal = num;
                }
            }
        }

        if (gradeVal !== null) {
            // Auto-fill/balance all 3 terms to match this direct final rating
            allTermsGrades[studentId][1] = gradeVal;
            allTermsGrades[studentId][2] = gradeVal;
            allTermsGrades[studentId][3] = gradeVal;

            updateSF9RowLive(studentId, allTermsGrades[studentId], target);
            markSF9Unsaved(true);
        }
    });

    // 3. Spreadsheet Keyboard Navigation (Enter, Up, Down, Ctrl+S)
    const sf9Table = document.querySelector(".sf9-master-table");
    if (sf9Table) {
        sf9Table.addEventListener("keydown", function (e) {
            const target = e.target;
            const isTermInput = target.classList.contains("sf9-grade-input");
            const isFinalInput = target.classList.contains("sf9-final-direct-input");
            if (!isTermInput && !isFinalInput) return;

            // Ctrl+S or Cmd+S
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                if (btnSaveConsolidatedSF9) btnSaveConsolidatedSF9.click();
                return;
            }

            const currentRow = target.closest("tr[data-sf9-student]");
            if (!currentRow) return;

            if (e.key === "Enter" || e.key === "ArrowDown") {
                e.preventDefault();
                const nextRow = (e.shiftKey && e.key === "Enter") 
                    ? currentRow.previousElementSibling 
                    : currentRow.nextElementSibling;
                if (nextRow && nextRow.matches("tr[data-sf9-student]")) {
                    const selector = isTermInput 
                        ? `.sf9-grade-input[data-term="${target.dataset.term}"]` 
                        : `.sf9-final-direct-input`;
                    const nextInp = nextRow.querySelector(selector);
                    if (nextInp) { nextInp.focus(); if (nextInp.select) nextInp.select(); }
                }
            } else if (e.key === "ArrowUp") {
                e.preventDefault();
                const prevRow = currentRow.previousElementSibling;
                if (prevRow && prevRow.matches("tr[data-sf9-student]")) {
                    const selector = isTermInput 
                        ? `.sf9-grade-input[data-term="${target.dataset.term}"]` 
                        : `.sf9-final-direct-input`;
                    const prevInp = prevRow.querySelector(selector);
                    if (prevInp) { prevInp.focus(); if (prevInp.select) prevInp.select(); }
                }
            }
        });
    }

    // 4. Save Consolidated Grades Action
    if (btnSaveConsolidatedSF9) {
        btnSaveConsolidatedSF9.addEventListener("click", async function () {
            if (!DATA.storeMatrixUrl) {
                showNotice("No active class assignment selected to save grades.", "err", 5000);
                return;
            }

            btnSaveConsolidatedSF9.disabled = true;
            if (btnSaveConsolidatedSF9Text) btnSaveConsolidatedSF9Text.textContent = "Saving...";
            if (sf9SaveStatusPill) {
                sf9SaveStatusPill.className = "sf9-save-status-pill saving";
                sf9SaveStatusPill.innerHTML = '<i data-lucide="loader-2" class="spin" style="width:13px;height:13px;"></i> <span>Saving grades...</span>';
                if (window.lucide) lucide.createIcons({ root: sf9SaveStatusPill });
            }

            const gradesPayload = {};
            document.querySelectorAll("tr[data-sf9-student]").forEach(row => {
                const studentId = row.dataset.sf9Student;
                gradesPayload[studentId] = {};
                for (let t = 1; t <= 3; t++) {
                    const inp = row.querySelector(`.sf9-grade-input[data-term="${t}"]`);
                    let val = inp ? inp.value.trim() : "";
                    gradesPayload[studentId][t] = {
                        value: val !== "" ? val : null
                    };
                }
            });

            try {
                const response = await fetch(DATA.storeMatrixUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": DATA.csrfToken,
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: JSON.stringify({
                        matrix: 1,
                        grades: gradesPayload
                    })
                });

                const result = await response.json();
                if (response.ok && result.success) {
                    markSF9Unsaved(false);
                    if (sf9SaveStatusPill) {
                        sf9SaveStatusPill.className = "sf9-save-status-pill saved";
                        sf9SaveStatusPill.innerHTML = `<i data-lucide="check" style="width:13px;height:13px;color:#16a34a;"></i> <span>All grades saved (${result.timestamp || 'now'})</span>`;
                        if (window.lucide) lucide.createIcons({ root: sf9SaveStatusPill });
                    }
                    showNotice(result.message || "All consolidated grades successfully saved and synchronized!", "ok", 5000);
                } else {
                    throw new Error(result.message || (result.errors ? Object.values(result.errors).flat().join(" ") : "Failed to save grades."));
                }
            } catch (err) {
                if (sf9SaveStatusPill) {
                    sf9SaveStatusPill.className = "sf9-save-status-pill unsaved";
                    sf9SaveStatusPill.innerHTML = '<i data-lucide="alert-triangle" style="width:13px;height:13px;color:#dc2626;"></i> <span>Failed to save</span>';
                    if (window.lucide) lucide.createIcons({ root: sf9SaveStatusPill });
                }
                showNotice("Error saving consolidated grades: " + (err.message || "Network error. Please try again."), "err", 7000);
            } finally {
                btnSaveConsolidatedSF9.disabled = false;
                if (btnSaveConsolidatedSF9Text) btnSaveConsolidatedSF9Text.textContent = "Save Consolidated Grades";
            }
        });
    }

    renderGrid();
});
</script>
@endsection
