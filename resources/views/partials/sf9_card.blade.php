{{-- SF 9 Official Progress Report Card Component (DepEd Form 138 / SF 9) --}}
{{-- Christ Centered Academy of Lipa City Inc. --}}
@php
    $student->loadMissing(['schoolYear', 'grades.subject']);

    $gradeRaw = strtolower(trim($student->grade_level ?? ''));

    // Default Advisers per grade level matching official DepEd Form 9 appointments
    $defaultAdvisers = [
        'kindergarten' => 'Jovi An U. Garcia',
        'nursery'      => 'Jovi An U. Garcia',
        'grade 1'      => 'Khyla Kate V. Silva',
        'grade 2'      => 'Laarni M. Ramos',
        'grade 3'      => 'Diane Leanne F. Fajutagana',
        'grade 4'      => 'Valarie E. Malabanan',
        'grade 5'      => 'Shenna Khimverly O. Reyes',
        'grade 6'      => 'May Schenley M. Castillo',
    ];

    // Determine Card Type
    if (!isset($cardType) || !$cardType) {
        if (str_contains($gradeRaw, 'kinder') || str_contains($gradeRaw, 'nursery')) {
            $cardType = 'kindergarten';
        } elseif (str_contains($gradeRaw, '1') || str_contains($gradeRaw, 'one')) {
            $cardType = 'grade_1';
        } elseif (
            str_contains($gradeRaw, '2') || str_contains($gradeRaw, 'two') ||
            str_contains($gradeRaw, '3') || str_contains($gradeRaw, 'three')
        ) {
            $cardType = 'grade_2_3';
        } else {
            $cardType = 'intermediate'; // Grade 4, 5, 6
        }
    }

    // Determine Teacher Name
    if (!isset($teacherName) || !$teacherName) {
        $assignedTeacher = \App\Models\SubjectAssignment::where('grade_level', $student->grade_level)
            ->with('teacher')
            ->first()?->teacher?->name;

        $teacherName = $assignedTeacher ?: ($defaultAdvisers[$gradeRaw] ?? 'Class Adviser');
    }

    // Grade display label
    $gradeDisplay = ucwords(trim($student->grade_level ?? ''));

    $activeGrades = $gradesList ?? $student->grades;

    // Helper for Trimester / 3-Term Academic Grades (Term 1, Term 2, Term 3)
    $getSubjectTermGrades = function($keywords) use ($activeGrades) {
        $matches = $activeGrades->filter(function($g) use ($keywords) {
            $name = strtolower($g->subject?->name ?? '');
            $code = strtolower($g->subject?->code ?? '');
            foreach ((array) $keywords as $kw) {
                $kwLower = strtolower($kw);
                if (str_contains($name, $kwLower) || str_contains($code, $kwLower)) {
                    return true;
                }
            }
            return false;
        });

        // Term 1, 2, 3 correspond to quarter 1, 2, 3
        $t1Record = $matches->firstWhere('quarter', 1);
        $t2Record = $matches->firstWhere('quarter', 2);
        $t3Record = $matches->firstWhere('quarter', 3);

        $t1 = $t1Record ? $t1Record->grade_value : null;
        $t2 = $t2Record ? $t2Record->grade_value : null;
        $t3 = $t3Record ? $t3Record->grade_value : null;

        $t1Num = ($t1 !== null && $t1 !== '') ? (float)$t1 : null;
        $t2Num = ($t2 !== null && $t2 !== '') ? (float)$t2 : null;
        $t3Num = ($t3 !== null && $t3 !== '') ? (float)$t3 : null;

        $valid = array_filter([$t1Num, $t2Num, $t3Num], fn($v) => $v !== null);
        $final = count($valid) > 0 ? round(array_sum($valid) / count($valid)) : null;

        return [
            't1' => $t1Num !== null ? round($t1Num) : null,
            't2' => $t2Num !== null ? round($t2Num) : null,
            't3' => $t3Num !== null ? round($t3Num) : null,
            'final' => $final,
            'remarks' => $final !== null ? ($final >= 75 ? 'Passed' : 'Failed') : '',
            'matched_subject_ids' => $matches->pluck('subject_id')->unique()->all(),
        ];
    };

    // Helper for Kindergarten Rating Values (CO, DV, BG)
    $getKinderTermGrades = function($keywords) use ($activeGrades) {
        $matches = $activeGrades->filter(function($g) use ($keywords) {
            $name = strtolower($g->subject?->name ?? '');
            $code = strtolower($g->subject?->code ?? '');
            foreach ((array) $keywords as $kw) {
                $kwLower = strtolower($kw);
                if (str_contains($name, $kwLower) || str_contains($code, $kwLower)) {
                    return true;
                }
            }
            return false;
        });

        $formatKinderVal = function($rec) {
            if (!$rec || $rec->grade_value === null || $rec->grade_value === '') return null;
            $valStr = strtoupper(trim((string)$rec->grade_value));
            if ($valStr === 'CO' || $valStr === 'C' || $valStr === '3' || $valStr === '3.00') return 'CO';
            if ($valStr === 'DV' || $valStr === 'D' || $valStr === '2' || $valStr === '2.00') return 'DV';
            if ($valStr === 'BG' || $valStr === 'B' || $valStr === '1' || $valStr === '1.00') return 'BG';
            $v = (float)$rec->grade_value;
            if ($v >= 90) return 'CO';
            if ($v >= 80) return 'DV';
            if ($v > 0) return 'BG';
            return $valStr;
        };

        $t1 = $formatKinderVal($matches->firstWhere('quarter', 1));
        $t2 = $formatKinderVal($matches->firstWhere('quarter', 2));
        $t3 = $formatKinderVal($matches->firstWhere('quarter', 3));

        $values = array_filter([$t1, $t2, $t3]);
        $final = end($values) ?: null;

        return [
            't1' => $t1,
            't2' => $t2,
            't3' => $t3,
            'final' => $final,
            'matched_subject_ids' => $matches->pluck('subject_id')->unique()->all(),
        ];
    };
@endphp

<div class="report-card-print-container">
    @if($cardType === 'kindergarten')
        @include('partials.sf9.kindergarten', [
            'student' => $student,
            'teacherName' => $teacherName,
            'getKinderTermGrades' => $getKinderTermGrades,
        ])
    @elseif($cardType === 'grade_1')
        @include('partials.sf9.grade_1', [
            'student' => $student,
            'teacherName' => $teacherName,
            'getSubjectTermGrades' => $getSubjectTermGrades,
        ])
    @elseif($cardType === 'grade_2_3')
        @include('partials.sf9.grade_2_3', [
            'student' => $student,
            'teacherName' => $teacherName,
            'gradeDisplay' => $gradeDisplay,
            'getSubjectTermGrades' => $getSubjectTermGrades,
        ])
    @else
        {{-- Intermediate (Grades 4, 5 & 6) --}}
        @include('partials.sf9.intermediate', [
            'student' => $student,
            'teacherName' => $teacherName,
            'gradeDisplay' => $gradeDisplay,
            'getSubjectTermGrades' => $getSubjectTermGrades,
        ])
    @endif
</div>

{{-- ============================================================== --}}
{{-- EXACT DEPED FORM 9 REPRODUCTION STYLES                         --}}
{{-- ============================================================== --}}
<style>
/* Typography & Container */
.report-card-print-container {
    font-family: 'Times New Roman', Times, serif;
    color: #000000;
    max-width: 1100px;
    margin: 0 auto;
    font-size: 8pt;
    line-height: 1.25;
}

.report-card-print-container * {
    box-sizing: border-box;
}

/* Page Layout */
.sf9-sheet-wrapper {
    display: flex;
    gap: 16px;
    justify-content: center;
    align-items: stretch;
}

.sf9-kinder-wrapper {
    display: flex;
    flex-direction: column;
    gap: 20px;
    align-items: center;
}

.sf9-page {
    width: 530px;
    background: #ffffff;
    border: 1.5px solid #000000;
    padding: 14px 16px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    position: relative;
    display: flex;
    flex-direction: column;
}

.sf9-form-tag {
    font-size: 7.5pt;
    font-style: italic;
    color: #000;
    margin-bottom: 2px;
}

/* Dual Header */
.sf9-header-grid {
    display: grid;
    grid-template-columns: 50px 1fr 50px;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
}

.sf9-seal-col {
    display: flex;
    align-items: center;
    justify-content: center;
}

.sf9-seal-img {
    width: 48px;
    height: 48px;
    object-fit: contain;
}

.sf9-header-center {
    text-align: center;
    line-height: 1.15;
}

.sf9-header-center .text-rep { font-size: 7.5pt; }
.sf9-header-center .text-deped { font-size: 7.5pt; font-weight: bold; }
.sf9-header-center .text-region { font-size: 7.5pt; }
.sf9-header-center .text-div { font-size: 7.5pt; }
.sf9-header-center .text-district { font-size: 7.5pt; }
.sf9-header-center .text-school { font-size: 9pt; font-weight: 800; margin-top: 1px; }
.sf9-header-center .text-title { font-size: 9.5pt; font-weight: 900; letter-spacing: 0.02em; margin-top: 2px; }
.sf9-header-center .text-sy { font-size: 7.5pt; font-weight: bold; }

/* Student Bio */
.sf9-student-bio, .sf9-kinder-bio {
    margin-bottom: 6px;
    font-size: 8pt;
    line-height: 1.4;
}

.bio-row {
    display: flex;
    gap: 10px;
    margin-bottom: 2px;
}

.bio-item {
    display: flex;
    align-items: baseline;
}

.bio-lbl {
    font-weight: bold;
    margin-right: 4px;
    white-space: nowrap;
}

.bio-val {
    border-bottom: 1px solid #000;
    flex-grow: 1;
    min-height: 14px;
    padding-left: 2px;
}

/* Dear Parents / Guardian */
.sf9-dear-parents {
    font-size: 7pt;
    line-height: 1.25;
    margin-bottom: 6px;
    text-align: justify;
}

.sf9-dear-parents p {
    margin: 2px 0;
    text-indent: 12px;
}

.sf9-kinder-intro {
    font-size: 7pt;
    line-height: 1.2;
    margin-bottom: 6px;
    text-align: justify;
    text-indent: 14px;
}

/* Section Title */
.sf9-section-title {
    font-size: 8.5pt;
    font-weight: 800;
    letter-spacing: 0.03em;
    margin: 4px 0 2px;
}

.sf9-table-subtitle {
    font-size: 7.5pt;
    margin: 5px 0 2px;
}

/* Common Table Styles */
.sf9-grades-table, .sf9-descriptors-table, .sf9-monitoring-table,
.sf9-attendance-horiz-table, .sf9-att-term-table, .sf9-kinder-areas-table,
.sf9-scale-table, .sf9-checklist-table {
    width: 100%;
    border-collapse: collapse;
    border: 1.5px solid #000000;
    font-size: 7.5pt;
}

.sf9-grades-table th, .sf9-grades-table td,
.sf9-descriptors-table th, .sf9-descriptors-table td,
.sf9-monitoring-table th, .sf9-monitoring-table td,
.sf9-attendance-horiz-table th, .sf9-attendance-horiz-table td,
.sf9-att-term-table th, .sf9-att-term-table td,
.sf9-kinder-areas-table th, .sf9-kinder-areas-table td,
.sf9-scale-table th, .sf9-scale-table td,
.sf9-checklist-table th, .sf9-checklist-table td {
    border: 1px solid #000000;
    padding: 2px 4px;
}

.sf9-grades-table thead tr, .sf9-descriptors-table thead tr,
.sf9-monitoring-table thead tr, .sf9-attendance-horiz-table thead tr,
.sf9-att-term-table thead tr, .sf9-kinder-areas-table thead tr,
.sf9-scale-table thead tr, .sf9-checklist-table thead tr {
    background: #f8fafc;
    font-weight: bold;
    text-align: center;
}

.td-subject-title {
    padding-left: 5px;
    font-weight: 500;
}

.td-sub-indent {
    padding-left: 18px !important;
    font-style: italic;
}

.td-grade-val, .td-rating-val {
    text-align: center;
    width: 28px;
}

.td-remarks-val {
    text-align: center;
    width: 60px;
    font-size: 7pt;
}

.tr-gen-avg {
    border-top: 1.5px solid #000;
}

.td-avg-system {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.avg-hint {
    font-size: 6.5pt;
    font-style: italic;
}

.avg-label {
    font-size: 7.5pt;
}

/* Scripture Verse Footer */
.sf9-verse-tagline {
    text-align: center;
    font-size: 7pt;
    font-style: italic;
    margin-top: auto;
    padding-top: 6px;
    color: #000000;
}

/* Grade 1 Specific */
.sf9-narratives-container {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 4px;
}

.narrative-term-block {
    border: 1px solid #000;
    padding: 3px 5px;
    background: #fff;
}

.narrative-term-title {
    font-weight: 800;
    font-size: 7.5pt;
    margin-bottom: 2px;
}

.narrative-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 6.8pt;
}

.narrative-table td {
    border: 1px solid #000;
    padding: 3px 4px;
}

.narrative-lbl-cell {
    width: 40%;
    font-weight: 600;
    background: #fafafa;
}

.narrative-content-cell {
    width: 60%;
    min-height: 22px;
    height: 24px;
}

.narrative-sig-row {
    font-size: 6.8pt;
    margin-top: 2px;
}

.sf9-g1-note {
    font-size: 6.8pt;
    line-height: 1.2;
    margin: 4px 0 3px;
    border-top: 1px dashed #000;
    padding-top: 3px;
}

.sf9-g1-note .note-title {
    font-size: 7pt;
    text-align: center;
}

.sf9-g1-note p {
    margin: 2px 0;
    text-align: justify;
}

/* Kindergarten Specific */
.sf9-kinder-page {
    width: 640px;
}

.sf9-checklist-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}

.sf9-checklist-table {
    font-size: 6.5pt;
    line-height: 1.15;
}

.sf9-checklist-table th, .sf9-checklist-table td {
    padding: 1.5px 2px;
}

.sf9-checklist-table .tr-domain {
    background: #e2e8f0;
    font-weight: 900;
    font-size: 6.8pt;
}

.sf9-checklist-table .tr-subdomain {
    background: #f1f5f9;
    font-weight: 700;
    font-size: 6.5pt;
}

.sf9-checklist-table .tr-group {
    background: #ffffff;
    font-weight: 600;
    font-size: 6.5pt;
}

.sf9-checklist-table .chk {
    width: 18px;
    text-align: center;
}

.sf9-kinder-page2-grid {
    display: grid;
    grid-template-columns: 1fr 1.35fr;
    gap: 12px;
}

.comments-header {
    text-align: center;
    margin-bottom: 6px;
    font-size: 8pt;
}

.term-comment-block {
    margin-bottom: 10px;
}

.term-label {
    font-weight: 800;
    font-size: 7.5pt;
    margin-bottom: 2px;
}

.ruled-lines {
    border: 1px solid #000;
    padding: 4px;
    min-height: 90px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.r-line {
    border-bottom: 1px dotted #999;
    height: 12px;
}

.sig-line-row {
    font-size: 7pt;
    margin-top: 3px;
}

.sf9-note-box {
    margin: 4px 0;
    font-size: 6.8pt;
    line-height: 1.2;
}

.sf9-note-box .note-title {
    font-weight: bold;
    text-align: center;
}

/* Horizontal Attendance (G2 to G6) */
.sf9-attendance-horiz-table {
    font-size: 7pt;
    text-align: center;
    margin-bottom: 6px;
}

.sf9-attendance-horiz-table .th-month-lbl {
    width: 25%;
    text-align: left;
}

.sf9-attendance-horiz-table .td-att-row-lbl {
    text-align: left;
    font-weight: 600;
    white-space: nowrap;
}

/* Comments Boxes (G2 to G6) */
.sf9-comments-container {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 6px;
}

.comment-box-term {
    border: 1px solid #000;
    padding: 4px 6px;
    min-height: 48px;
    position: relative;
}

.comment-term-label {
    font-size: 7.5pt;
    margin-bottom: 2px;
}

/* Parent Signatures (G2 to G6) */
.sf9-parent-sigs {
    margin-bottom: 6px;
    font-size: 7.5pt;
}

.sig-lines-list {
    margin-top: 4px;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.sig-item-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
}

.sig-term-lbl {
    width: 50px;
    white-space: nowrap;
}

.sig-line-blank {
    flex-grow: 1;
    white-space: nowrap;
    overflow: hidden;
}

/* Transfer Certificate & Cancellation */
.sf9-transfer-section, .sf9-transfer-box {
    border-top: 1.5px solid #000;
    padding-top: 4px;
    margin-top: 4px;
    font-size: 7pt;
    line-height: 1.25;
}

.transfer-title {
    font-size: 7.8pt;
    letter-spacing: 0.02em;
    margin-bottom: 2px;
}

.transfer-body, .transfer-statement {
    text-align: justify;
    margin-bottom: 3px;
}

.transfer-admitted-row {
    display: flex;
    justify-content: space-between;
    margin: 3px 0;
}

.transfer-approve-lbl {
    font-size: 7pt;
    margin-top: 2px;
}

.transfer-sigs-row, .transfer-sigs {
    display: flex;
    justify-content: space-between;
    margin-top: 8px;
    padding: 0 10px;
}

.sig-col, .sig-block {
    min-width: 140px;
}

.sig-name {
    font-size: 7.5pt;
}

.sig-role, .sig-title {
    font-size: 6.8pt;
    color: #1e293b;
}

.sf9-cancellation-section {
    border-top: 1px dashed #000;
    padding-top: 3px;
    margin-top: 4px;
    font-size: 7pt;
}

.cancel-title {
    font-size: 7.2pt;
    margin-bottom: 2px;
}

.cancel-fields {
    display: flex;
    justify-content: space-between;
    margin-bottom: 6px;
}

.cancel-head-sig {
    margin-top: 6px;
}

/* Utilities */
.flex-grow { flex-grow: 1; }
.flex-1 { flex: 1; }
.flex-2 { flex: 2; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.font-bold { font-weight: bold; }
.font-mono { font-family: monospace; letter-spacing: 0.05em; }
.underline { text-decoration: underline; }
.text-danger { color: #b91c1c; }

/* Responsive preview */
@media screen and (max-width: 1024px) {
    .sf9-sheet-wrapper {
        flex-direction: column;
        align-items: center;
    }
    .sf9-page {
        width: 100%;
        max-width: 580px;
    }
}

/* Strict Official Print Media Rules */
@media print {
    @page {
        size: letter landscape;
        margin: 6mm 8mm;
    }

    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    body * {
        visibility: visible !important;
    }

    .report-card-print-container {
        max-width: 100% !important;
        margin: 0 !important;
    }

    .sf9-sheet-wrapper {
        display: flex !important;
        flex-direction: row !important;
        gap: 6mm !important;
        justify-content: space-between !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .sf9-page {
        width: 48.5% !important;
        border: 1.5px solid #000000 !important;
        box-shadow: none !important;
        padding: 4mm 5mm !important;
        margin: 0 !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .sf9-kinder-wrapper {
        display: block !important;
    }

    .sf9-kinder-page {
        width: 100% !important;
        max-width: 100% !important;
        page-break-after: always !important;
        break-after: page !important;
    }

    .sf9-page-break {
        page-break-before: always !important;
        break-before: page !important;
    }

    .no-print, .btn, header, nav, footer, .sidebar, .topbar {
        display: none !important;
    }
}
</style>
