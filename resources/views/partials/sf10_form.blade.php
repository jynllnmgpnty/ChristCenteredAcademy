{{-- Official DepEd Learner Permanent Record for Elementary School (SF10-ES / Formerly Form 137) --}}
{{-- Christ Centered Academy of Lipa City Inc. (School ID: 427030, Division: Lipa City) --}}
@php
    $student = $documentRequest->student;
    $gradeRaw = strtolower(trim($student?->grade_level ?? ''));

    // Resolve Name Extension if present (e.g. Jr., III)
    $rawFirst = trim($student?->first_name ?? '');
    $nameExtension = '';
    if (preg_match('/\b(Jr\.?|Sr\.?|III|IV|II|I)\b/i', $rawFirst, $extMatch)) {
        $nameExtension = strtoupper($extMatch[1]);
        $cleanFirst = trim(preg_replace('/\b(Jr\.?|Sr\.?|III|IV|II|I)\b/i', '', $rawFirst));
    } else {
        $cleanFirst = $rawFirst;
    }

    // Next Grade Level Eligibility
    $nextGradeMap = [
        'kindergarten' => 'Grade 1',
        'nursery'      => 'Kindergarten',
        'grade 1'      => 'Grade 2',
        'grade 2'      => 'Grade 3',
        'grade 3'      => 'Grade 4',
        'grade 4'      => 'Grade 5',
        'grade 5'      => 'Grade 6',
        'grade 6'      => 'Grade 7 (Junior High School)',
    ];
    $eligibleNextGrade = $nextGradeMap[$gradeRaw] ?? 'Next Grade Level';

    // Default Advisers per grade level matching official DepEd Form 9/10 appointments
    $defaultAdvisers = [
        1 => 'Khyla Kate V. Silva',
        2 => 'Laarni M. Ramos',
        3 => 'Diane Leanne F. Fajutagana',
        4 => 'Valarie E. Malabanan',
        5 => 'Shenna Khimverly O. Reyes',
        6 => 'May Schenley M. Castillo',
    ];

    // Official Curriculum Learning Areas per DepEd & CCA Elementary Catalog
    $curriculumSubjects = [
        1 => [
            'Bible/Christian Living',
            'MAKABANSA',
            'Language',
            'Reading and Literacy',
            'Mathematics',
            'Science',
            'GMRC',
            'Writing',
        ],
        2 => [
            'Bible/Christian Living',
            'English',
            'Mathematics',
            'Science',
            'Filipino',
            'MAKABANSA',
            'GMRC',
            'Writing',
        ],
        3 => [
            'Bible/Christian Living',
            'English',
            'Mathematics',
            'Science',
            'Filipino',
            'MAKABANSA',
            'GMRC',
            'Writing',
        ],
        4 => [
            'Bible/Christian Living',
            'English',
            'Mathematics',
            'Science',
            'Filipino',
            'Araling Panlipunan',
            'EPP/TLE',
            'MAPEH',
            'GMRC',
            'Writing',
        ],
        5 => [
            'Bible/Christian Living',
            'English',
            'Mathematics',
            'Science',
            'Filipino',
            'Araling Panlipunan',
            'EPP/TLE',
            'MAPEH',
            'GMRC',
            'Writing',
        ],
        6 => [
            'Bible/Christian Living',
            'English',
            'Mathematics',
            'Science',
            'Filipino',
            'Araling Panlipunan',
            'EPP/TLE',
            'MAPEH',
            'GMRC',
            'Writing',
        ],
    ];

    // Helper to build scholastic box for each grade level
    $buildScholasticBox = function(int $gradeNum, string $gradeLabel) use ($student, $defaultAdvisers, $curriculumSubjects) {
        $defaultSubjects = $curriculumSubjects[$gradeNum] ?? $curriculumSubjects[1];
        $defaultTeacher = $defaultAdvisers[$gradeNum] ?? 'Class Adviser';

        // Match student's enrollment for this grade
        $enrollment = $student?->enrollments?->first(function($e) use ($gradeNum, $gradeLabel) {
            $g = strtolower($e->grade_level ?? '');
            return str_contains($g, (string)$gradeNum) || str_contains($g, strtolower($gradeLabel));
        });

        $schoolYearName = $enrollment?->schoolYear?->name;
        if (!$schoolYearName && $student && (str_contains(strtolower($student->grade_level ?? ''), (string)$gradeNum) || str_contains(strtolower($student->grade_level ?? ''), strtolower($gradeLabel)))) {
            $schoolYearName = $student->schoolYear?->name;
        }

        $sectionName = $enrollment?->section ?: ($student?->section ?: 'A');

        // Filter student's recorded grades
        $gradeRecords = collect();
        if ($student && $student->grades) {
            $gradeRecords = $student->grades->filter(function($g) use ($gradeNum, $gradeLabel, $enrollment) {
                $subjGrade = strtolower($g->subject?->grade_level ?? '');
                if ($enrollment && $g->school_year_id == $enrollment->school_year_id) {
                    return true;
                }
                return str_contains($subjGrade, (string)$gradeNum) || str_contains($subjGrade, strtolower($gradeLabel));
            });
        }

        $subjectsData = [];
        $allFinals = [];
        foreach ($defaultSubjects as $subjName) {
            $matching = $gradeRecords->filter(function($g) use ($subjName) {
                $name = strtolower($g->subject?->name ?? '');
                $code = strtolower($g->subject?->code ?? '');
                $target = strtolower($subjName);
                return str_contains($name, $target) || str_contains($target, $name) || str_contains($code, $target);
            });

            $q1 = $matching->firstWhere('quarter', 1)?->grade_value;
            $q2 = $matching->firstWhere('quarter', 2)?->grade_value;
            $q3 = $matching->firstWhere('quarter', 3)?->grade_value;
            $q4 = $matching->firstWhere('quarter', 4)?->grade_value;

            $nums = array_filter([(float)$q1, (float)$q2, (float)$q3, (float)$q4], fn($v) => $v > 0);
            $final = count($nums) > 0 ? round(array_sum($nums) / count($nums)) : null;
            if ($final !== null) {
                $allFinals[] = $final;
            }

            $remarks = $final !== null ? ($final >= 75 ? 'Passed' : 'Failed') : '';

            $subjectsData[] = [
                'name' => $subjName,
                'q1' => $q1 ? round((float)$q1) : '',
                'q2' => $q2 ? round((float)$q2) : '',
                'q3' => $q3 ? round((float)$q3) : '',
                'q4' => $q4 ? round((float)$q4) : '',
                'final' => $final !== null ? $final : '',
                'remarks' => $remarks,
            ];
        }

        $genAvg = count($allFinals) > 0 ? round(array_sum($allFinals) / count($allFinals)) : null;
        $genAvgRemarks = $genAvg !== null ? ($genAvg >= 75 ? 'Promoted' : 'Retained') : '';

        return [
            'gradeNum' => $gradeNum,
            'gradeLabel' => $gradeLabel,
            'schoolYearName' => $schoolYearName ?: '',
            'sectionName' => $schoolYearName ? $sectionName : '',
            'teacherName' => $defaultTeacher,
            'subjects' => $subjectsData,
            'generalAverage' => $genAvg !== null ? $genAvg : '',
            'generalRemarks' => $genAvgRemarks,
            'hasData' => !empty($schoolYearName) || count($allFinals) > 0,
        ];
    };

    // Pre-calculate boxes for Grades 1 through 6
    $box1 = $buildScholasticBox(1, 'One');
    $box2 = $buildScholasticBox(2, 'Two');
    $box3 = $buildScholasticBox(3, 'Three');
    $box4 = $buildScholasticBox(4, 'Four');
    $box5 = $buildScholasticBox(5, 'Five');
    $box6 = $buildScholasticBox(6, 'Six');

    // Blank / Transferee Boxes 7 & 8
    $boxBlankA = [
        'gradeNum' => '',
        'gradeLabel' => '',
        'schoolYearName' => '',
        'sectionName' => '',
        'teacherName' => '',
        'subjects' => array_map(fn($n) => ['name' => '', 'q1' => '', 'q2' => '', 'q3' => '', 'q4' => '', 'final' => '', 'remarks' => ''], range(1, 8)),
        'generalAverage' => '',
        'generalRemarks' => '',
        'hasData' => false,
    ];
    $boxBlankB = $boxBlankA;

    // Eligibility Defaults
    $eligSchoolName = $student?->previous_school ?: 'Christ Centered Academy of Lipa City Inc.';
    $eligSchoolId = '427030';
    $eligSchoolAddr = 'Purok 1, Inosluban, Lipa City, Batangas';
@endphp

<div class="sf10-wrapper">

    {{-- ============================================================== --}}
    {{-- SHEET 1: HEADER, PERSONAL INFO, ELIGIBILITY & GRADES 1 TO 4    --}}
    {{-- ============================================================== --}}
    <div class="sf10-sheet sf10-page-1" id="sf10-sheet-1">

        {{-- ── 1. Official DepEd Dual-Logo Header ── --}}
        <div class="sf10-header">
            <div class="sf10-header-left">
                <div class="sf10-tag font-bold">SF10-ES</div>
                <img src="{{ asset('images/New-DepEd-Official-Seal.webp') }}" alt="DepEd Seal" class="sf10-seal-img">
            </div>
            <div class="sf10-header-center">
                <div class="sf10-country">Republic of the Philippines</div>
                <div class="sf10-dept">Department of Education</div>
                <div class="sf10-form-title">Learner Permanent Record for Elementary School (SF10-ES)</div>
                <div class="sf10-formerly">(Formerly Form 137)</div>
            </div>
            <div class="sf10-header-right">
                <div class="sf10-deped-brand">
                    <svg viewBox="0 0 160 55" width="128" height="44" class="deped-vector-logo" aria-label="Department of Education Logo">
                        <path d="M 98 14 C 95 9, 98 4, 102 2 C 103 6, 107 8, 105 13 C 109 10, 114 12, 112 16 C 117 14, 120 17, 116 21 C 111 23, 106 20, 103 16 Z" fill="#f59e0b"/>
                        <path d="M 103 8 C 101 12, 104 15, 107 14 C 106 11, 104 9, 103 8 Z" fill="#ef4444"/>
                        <text x="6" y="32" font-family="'Arial Black', Arial, sans-serif" font-weight="900" font-size="28" fill="#0038a8" letter-spacing="-1">Dep</text>
                        <text x="66" y="32" font-family="'Arial Black', Arial, sans-serif" font-weight="900" font-size="28" fill="#ce1126" letter-spacing="-1">ED</text>
                        <text x="7" y="44" font-family="Arial, Helvetica, sans-serif" font-weight="800" font-size="6.8" fill="#0038a8" letter-spacing="1.2">DEPARTMENT</text>
                        <text x="72" y="44" font-family="Arial, Helvetica, sans-serif" font-weight="800" font-size="6.8" fill="#0038a8" letter-spacing="0.5">OF EDUCATION</text>
                    </svg>
                </div>
            </div>
        </div>

        {{-- ── 2. LEARNER'S PERSONAL INFORMATION ── --}}
        <div class="sf10-sec-wrap">
            <div class="sf10-sec-bar">LEARNER'S PERSONAL INFORMATION</div>
            <div class="sf10-sec-content">
                <div class="sf10-info-row">
                    <div class="sf10-info-cell flex-2">
                        <span class="sf10-lbl">LAST NAME:</span>
                        <span class="sf10-val sf10-fill font-bold">{{ strtoupper($student?->last_name ?? '') }}</span>
                    </div>
                    <div class="sf10-info-cell flex-2">
                        <span class="sf10-lbl">FIRST NAME:</span>
                        <span class="sf10-val sf10-fill font-bold">{{ strtoupper($cleanFirst) }}</span>
                    </div>
                    <div class="sf10-info-cell flex-1">
                        <span class="sf10-lbl">NAME EXTN. (Jr,I,II):</span>
                        <span class="sf10-val sf10-fill font-bold">{{ $nameExtension }}</span>
                    </div>
                    <div class="sf10-info-cell flex-2">
                        <span class="sf10-lbl">MIDDLE NAME:</span>
                        <span class="sf10-val sf10-fill font-bold">{{ strtoupper($student?->middle_name ?? '') }}</span>
                    </div>
                </div>

                <div class="sf10-info-row sf10-info-row-bottom">
                    <div class="sf10-info-cell flex-3">
                        <span class="sf10-lbl">Learner Reference Number (LRN):</span>
                        <span class="sf10-lrn-box font-bold">{{ $student?->lrn ?: '—' }}</span>
                    </div>
                    <div class="sf10-info-cell flex-2">
                        <span class="sf10-lbl">Birthdate (mm/dd/yyyy):</span>
                        <span class="sf10-val sf10-fill">{{ $student?->date_of_birth ? $student->date_of_birth->format('m/d/Y') : '' }}</span>
                    </div>
                    <div class="sf10-info-cell flex-1">
                        <span class="sf10-lbl">Sex:</span>
                        <span class="sf10-val sf10-fill">{{ $student?->gender ? ucfirst($student->gender) : '' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── 3. ELIGIBILITY FOR ELEMENTARY SCHOOL ENROLMENT ── --}}
        <div class="sf10-sec-wrap">
            <div class="sf10-sec-bar">ELIGIBILITY FOR ELEMENTARY SCHOOL ENROLMENT</div>
            <div class="sf10-sec-content">
                <div class="sf10-elig-row">
                    <span class="sf10-lbl">Credential Presented for Grade 1:</span>
                    <label class="sf10-chk-lbl"><span class="sf10-box-check">☑</span> Kinder Progress Report</label>
                    <label class="sf10-chk-lbl"><span class="sf10-box-check">☐</span> ECCD Checklist</label>
                    <label class="sf10-chk-lbl"><span class="sf10-box-check">☐</span> Kindergarten Certificate of Completion</label>
                </div>
                <div class="sf10-elig-row">
                    <div class="sf10-info-cell flex-3">
                        <span class="sf10-lbl">Name of School:</span>
                        <span class="sf10-val sf10-fill">{{ $eligSchoolName }}</span>
                    </div>
                    <div class="sf10-info-cell flex-1">
                        <span class="sf10-lbl">School ID:</span>
                        <span class="sf10-val sf10-fill">{{ $eligSchoolId }}</span>
                    </div>
                    <div class="sf10-info-cell flex-3">
                        <span class="sf10-lbl">Address of School:</span>
                        <span class="sf10-val sf10-fill">{{ $eligSchoolAddr }}</span>
                    </div>
                </div>
                <div class="sf10-elig-row">
                    <span class="sf10-lbl" style="font-style: italic;">Other Credential Presented:</span>
                    <label class="sf10-chk-lbl"><span class="sf10-box-check">☐</span> PEPT Passer Rating:</label>
                    <span class="sf10-val sf10-fill" style="min-width: 65px;"></span>
                    <span class="sf10-lbl">Date of Examination/Assessment (mm/dd/yyyy):</span>
                    <span class="sf10-val sf10-fill" style="min-width: 85px;"></span>
                    <label class="sf10-chk-lbl"><span class="sf10-box-check">☐</span> Others (Pls. Specify):</label>
                    <span class="sf10-val sf10-fill flex-1"></span>
                </div>
                <div class="sf10-elig-row sf10-info-row-bottom">
                    <div class="sf10-info-cell flex-3">
                        <span class="sf10-lbl">Name and Address of Testing Center:</span>
                        <span class="sf10-val sf10-fill"></span>
                    </div>
                    <div class="sf10-info-cell flex-2">
                        <span class="sf10-lbl">Remark:</span>
                        <span class="sf10-val sf10-fill"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── 4. SCHOLASTIC RECORD (Page 1: Grades 1, 2, 3, 4) ── --}}
        <div class="sf10-sec-wrap sf10-scholastic-section">
            <div class="sf10-sec-bar">SCHOLASTIC RECORD</div>
            <div class="sf10-boxes-grid">
                {{-- Box 1: Grade 1 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box1, 'gradeWord' => 'One'])

                {{-- Box 2: Grade 2 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box2, 'gradeWord' => 'Two'])

                {{-- Box 3: Grade 3 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box3, 'gradeWord' => 'Three'])

                {{-- Box 4: Grade 4 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box4, 'gradeWord' => 'Four'])
            </div>
        </div>

        {{-- Footer Tag Page 1 --}}
        <div class="sf10-footer-row">
            <div></div>
            <div class="sf10-rev-tag">SFRT 2017</div>
        </div>

    </div>{{-- End Sheet 1 --}}


    {{-- ============================================================== --}}
    {{-- SHEET 2: SCHOLASTIC RECORD (GRADES 5, 6) & TRANSFER CERTS      --}}
    {{-- ============================================================== --}}
    <div class="sf10-sheet sf10-page-2" id="sf10-sheet-2">

        {{-- Page 2 Header Tag --}}
        <div class="sf10-p2-header">
            <span class="font-bold">SF10-ES</span>
            <span class="sf10-p2-page-lbl">Page 2 of 2</span>
        </div>

        {{-- ── 5. SCHOLASTIC RECORD (Page 2: Grades 5, 6 & Extra / Transferee Boxes) ── --}}
        <div class="sf10-sec-wrap sf10-scholastic-section">
            <div class="sf10-sec-bar">SCHOLASTIC RECORD</div>
            <div class="sf10-boxes-grid">
                {{-- Box 5: Grade 5 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box5, 'gradeWord' => 'Five'])

                {{-- Box 6: Grade 6 --}}
                @include('partials.sf10_scholastic_box', ['box' => $box6, 'gradeWord' => 'Six'])

                {{-- Box 7: Remedial / Transferee Box --}}
                @include('partials.sf10_scholastic_box', ['box' => $boxBlankA, 'gradeWord' => ''])

                {{-- Box 8: Remedial / Transferee Box --}}
                @include('partials.sf10_scholastic_box', ['box' => $boxBlankB, 'gradeWord' => ''])
            </div>
        </div>

        {{-- ── 6. FOR TRANSFER OUT / ELEMENTARY SCHOOL COMPLETER ONLY ── --}}
        <div class="sf10-sec-wrap sf10-cert-section">
            <div class="sf10-sec-bar">For Transfer Out /Elementary School Completer Only</div>
            <div class="sf10-cert-content">

                {{-- Certification Block 1 (Primary / Current CCA Certification) --}}
                <div class="sf10-cert-block">
                    <div class="sf10-cert-title font-bold">CERTIFICATION</div>
                    <div class="sf10-cert-line">
                        I CERTIFY that this is a true record of <span class="sf10-val sf10-fill font-bold" style="min-width: 250px;">{{ $fullName }}</span> with LRN <span class="sf10-val sf10-fill font-bold" style="min-width: 140px;">{{ $student?->lrn ?: 'On File' }}</span> and that he/she is eligible for admission to Grade <span class="sf10-val sf10-fill font-bold" style="min-width: 60px;">{{ $eligibleNextGrade }}</span>.
                    </div>
                    <div class="sf10-cert-line">
                        School Name: <span class="sf10-val sf10-fill" style="min-width: 260px;">Christ Centered Academy of Lipa City Inc.</span>
                        School ID: <span class="sf10-val sf10-fill" style="min-width: 80px;">427030</span>
                        Division: <span class="sf10-val sf10-fill" style="min-width: 100px;">Lipa City</span>
                        Last School Year Attended: <span class="sf10-val sf10-fill" style="min-width: 110px;">{{ $schoolYearName }}</span>
                    </div>
                    <div class="sf10-cert-sig-grid">
                        <div class="sf10-cert-date-col">
                            Date: <span class="sf10-val sf10-fill" style="min-width: 130px;">{{ $issueDateShort }}</span>
                        </div>
                        <div class="sf10-cert-sig-col">
                            <span class="sf10-head-name font-bold">MA. VENUS P. ALEJANDRO, MCE DEL (h.c.)</span>
                            <div class="sf10-head-title">Signature of Principal/School Head over Printed Name</div>
                        </div>
                        <div class="sf10-cert-seal-col">
                            (Affix School Seal here)
                        </div>
                    </div>
                </div>

                {{-- Certification Block 2 (Transfer / Future Completer) --}}
                <div class="sf10-cert-block">
                    <div class="sf10-cert-title font-bold">CERTIFICATION</div>
                    <div class="sf10-cert-line">
                        I CERTIFY that this is a true record of <span class="sf10-val sf10-fill" style="min-width: 250px;"></span> with LRN <span class="sf10-val sf10-fill" style="min-width: 140px;"></span> and that he/she is eligible for admission to Grade <span class="sf10-val sf10-fill" style="min-width: 60px;"></span>.
                    </div>
                    <div class="sf10-cert-line">
                        School Name: <span class="sf10-val sf10-fill" style="min-width: 260px;"></span>
                        School ID: <span class="sf10-val sf10-fill" style="min-width: 80px;"></span>
                        Division: <span class="sf10-val sf10-fill" style="min-width: 100px;"></span>
                        Last School Year Attended: <span class="sf10-val sf10-fill" style="min-width: 110px;"></span>
                    </div>
                    <div class="sf10-cert-sig-grid">
                        <div class="sf10-cert-date-col">
                            Date: <span class="sf10-val sf10-fill" style="min-width: 130px;"></span>
                        </div>
                        <div class="sf10-cert-sig-col">
                            <span class="sf10-head-name font-bold">&nbsp;</span>
                            <div class="sf10-head-title">Signature of Principal/School Head over Printed Name</div>
                        </div>
                        <div class="sf10-cert-seal-col">
                            (Affix School Seal here)
                        </div>
                    </div>
                </div>

                {{-- Certification Block 3 (Transfer / Future Completer) --}}
                <div class="sf10-cert-block">
                    <div class="sf10-cert-title font-bold">CERTIFICATION</div>
                    <div class="sf10-cert-line">
                        I CERTIFY that this is a true record of <span class="sf10-val sf10-fill" style="min-width: 250px;"></span> with LRN <span class="sf10-val sf10-fill" style="min-width: 140px;"></span> and that he/she is eligible for admission to Grade <span class="sf10-val sf10-fill" style="min-width: 60px;"></span>.
                    </div>
                    <div class="sf10-cert-line">
                        School Name: <span class="sf10-val sf10-fill" style="min-width: 260px;"></span>
                        School ID: <span class="sf10-val sf10-fill" style="min-width: 80px;"></span>
                        Division: <span class="sf10-val sf10-fill" style="min-width: 100px;"></span>
                        Last School Year Attended: <span class="sf10-val sf10-fill" style="min-width: 110px;"></span>
                    </div>
                    <div class="sf10-cert-sig-grid">
                        <div class="sf10-cert-date-col">
                            Date: <span class="sf10-val sf10-fill" style="min-width: 130px;"></span>
                        </div>
                        <div class="sf10-cert-sig-col">
                            <span class="sf10-head-name font-bold">&nbsp;</span>
                            <div class="sf10-head-title">Signature of Principal/School Head over Printed Name</div>
                        </div>
                        <div class="sf10-cert-seal-col">
                            (Affix School Seal here)
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Footer Tag Page 2 --}}
        <div class="sf10-footer-row">
            <div class="sf10-rev-tag" style="font-style: italic;">May add Certification Box if needed</div>
            <div class="sf10-rev-tag">SFRT Revised 2017</div>
        </div>

    </div>{{-- End Sheet 2 --}}

</div>

{{-- ============================================================== --}}
{{-- EXACT DEPED FORM SF10-ES REPRODUCTION STYLES                   --}}
{{-- ============================================================== --}}
<style @nonce>
.sf10-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 30px;
    width: 100%;
}

.sf10-sheet {
    width: 210mm;
    min-height: 297mm;
    background: #ffffff;
    box-sizing: border-box;
    padding: 7mm 8mm 7mm 8mm;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #cbd5e1;
    font-family: Arial, Helvetica, sans-serif;
    color: #000000;
    font-size: 7pt;
    line-height: 1.15;
    position: relative;
    display: flex;
    flex-direction: column;
}

.sf10-sheet * {
    box-sizing: border-box;
}

/* Header */
.sf10-header {
    display: grid;
    grid-template-columns: 80px 1fr 130px;
    align-items: center;
    margin-bottom: 4px;
}

.sf10-header-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.sf10-tag {
    font-size: 7.5pt;
    font-weight: 900;
    color: #000000;
}

.sf10-seal-img {
    width: 48px;
    height: 48px;
    object-fit: contain;
}

.sf10-header-center {
    text-align: center;
}

.sf10-country {
    font-size: 8pt;
    color: #000;
}

.sf10-dept {
    font-size: 8.5pt;
    font-weight: bold;
    color: #000;
}

.sf10-form-title {
    font-size: 11pt;
    font-weight: 900;
    color: #000;
    margin: 1px 0;
    letter-spacing: -0.01em;
}

.sf10-formerly {
    font-size: 7.5pt;
    font-style: italic;
    color: #000;
}

.sf10-header-right {
    display: flex;
    justify-content: flex-end;
}

.sf10-deped-brand {
    text-align: right;
}

/* Sections & Bars */
.sf10-sec-wrap {
    margin-bottom: 4px;
    border: 1px solid #000000;
}

.sf10-sec-bar {
    background: #d1d5db;
    border-bottom: 1px solid #000000;
    font-size: 7.2pt;
    font-weight: 900;
    text-align: center;
    text-transform: uppercase;
    padding: 1.5px 4px;
    color: #000000;
    letter-spacing: 0.04em;
}

.sf10-sec-content {
    padding: 3px 6px;
}

/* Info Rows & Fields */
.sf10-info-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 2px;
}

.sf10-info-row-bottom {
    margin-bottom: 0;
}

.sf10-info-cell {
    display: flex;
    align-items: baseline;
    gap: 4px;
}

.sf10-lbl {
    font-size: 6.8pt;
    font-weight: 700;
    white-space: nowrap;
    color: #000;
}

.sf10-val {
    border-bottom: 0.8px solid #000000;
    padding: 0 3px;
    min-height: 12px;
    display: inline-block;
}

.sf10-lrn-box {
    border: 1px solid #000000;
    padding: 1px 12px;
    display: inline-block;
    font-size: 7.5pt;
    letter-spacing: 0.05em;
    background: #fafafa;
}

/* Eligibility */
.sf10-elig-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 2px;
}

.sf10-chk-lbl {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: 6.8pt;
    white-space: nowrap;
    cursor: default;
}

.sf10-box-check {
    font-size: 8pt;
    line-height: 1;
}

/* Scholastic Record 2x2 Grid */
.sf10-scholastic-section {
    border: none;
    margin-bottom: 4px;
}

.sf10-scholastic-section > .sf10-sec-bar {
    border: 1px solid #000;
    border-bottom: none;
}

.sf10-boxes-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px;
    border: 1px solid #000;
    padding: 4px;
    background: #ffffff;
}

/* Single Scholastic Box */
.sf10-box {
    border: 1px solid #000000;
    display: flex;
    flex-direction: column;
    background: #ffffff;
}

.sf10-box-head {
    padding: 2px 4px;
    border-bottom: 1px solid #000000;
    font-size: 6.2pt;
    line-height: 1.25;
}

.sf10-head-line {
    display: flex;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 1px;
}

.sf10-line-item {
    display: flex;
    align-items: baseline;
    gap: 2px;
    white-space: nowrap;
}

.sf10-bx-fill {
    border-bottom: 0.8px solid #000;
    display: inline-block;
    padding: 0 2px;
    min-height: 10px;
}

/* Scholastic Table */
.sf10-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 6.2pt;
}

.sf10-table th, .sf10-table td {
    border: 0.8px solid #000000;
    padding: 1.2px 2px;
    line-height: 1.1;
}

.sf10-table thead tr {
    background: #f8fafc;
}

.sf10-table th {
    font-weight: 700;
    text-align: center;
}

.th-learn { width: 44%; text-align: center; }
.th-qtr { text-align: center; }
.th-q { width: 8.5%; text-align: center; font-weight: 700; }
.th-final { width: 12%; text-align: center; }
.th-rem { width: 18%; text-align: center; }

.td-subj {
    font-size: 6.2pt;
    padding-left: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.td-grade {
    text-align: center;
    font-size: 6.2pt;
}

.td-rem {
    text-align: center;
    font-size: 5.8pt;
}

.tr-gen-avg {
    font-weight: 900;
    background: #f1f5f9;
}

.td-gen-avg-lbl {
    font-weight: 900;
    text-align: left;
    padding-left: 3px;
}

/* Remedial Sub-table */
.sf10-remedial-wrap {
    border-top: 1px solid #000;
    margin-top: auto;
}

.sf10-remedial-head {
    font-size: 5.8pt;
    font-weight: 700;
    padding: 1px 3px;
    display: flex;
    justify-content: space-between;
    background: #fafafa;
    border-bottom: 0.8px solid #000;
}

.sf10-rem-line {
    border-bottom: 0.8px solid #000;
    display: inline-block;
    width: 45px;
}

.sf10-remedial-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 5.5pt;
}

.sf10-remedial-table th, .sf10-remedial-table td {
    border: 0.8px solid #000;
    padding: 1px 2px;
    text-align: center;
}

.sf10-remedial-table th {
    background: #f8fafc;
    font-weight: 700;
}

/* Page 2 Specifics */
.sf10-p2-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 7.5pt;
    margin-bottom: 3px;
}

.sf10-cert-section {
    border: 1px solid #000;
    margin-top: 4px;
}

.sf10-cert-content {
    padding: 3px 4px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.sf10-cert-block {
    border: 1px solid #000;
    padding: 3px 6px;
    background: #ffffff;
}

.sf10-cert-title {
    text-align: center;
    font-size: 7pt;
    margin-bottom: 2px;
    letter-spacing: 0.05em;
}

.sf10-cert-line {
    font-size: 6.5pt;
    line-height: 1.45;
    margin-bottom: 2px;
}

.sf10-cert-sig-grid {
    display: grid;
    grid-template-columns: 180px 1fr 140px;
    align-items: flex-end;
    gap: 8px;
    margin-top: 3px;
    font-size: 6.5pt;
}

.sf10-cert-sig-col {
    text-align: center;
}

.sf10-head-name {
    font-size: 7pt;
    border-bottom: 0.8px solid #000;
    display: inline-block;
    padding: 0 8px;
}

.sf10-head-title {
    font-size: 5.8pt;
    margin-top: 1px;
}

.sf10-cert-seal-col {
    text-align: right;
    font-size: 6pt;
    font-style: italic;
    color: #475569;
}

/* Footer Tag */
.sf10-footer-row {
    display: flex;
    justify-content: space-between;
    font-size: 6.5pt;
    margin-top: auto;
    padding-top: 2px;
}

.sf10-rev-tag {
    font-weight: bold;
    color: #000;
}

/* Flex Helpers */
.flex-1 { flex: 1; }
.flex-2 { flex: 2; }
.flex-3 { flex: 3; }
.font-bold { font-weight: bold; }

/* ─── PRINT MEDIA QUERY ─── */
@media print {
    .sf10-wrapper {
        display: block !important;
        width: 100% !important;
        gap: 0 !important;
    }

    .sf10-sheet {
        width: 100% !important;
        min-height: auto !important;
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .sf10-page-1 {
        page-break-after: always !important;
        break-after: page !important;
    }

    .sf10-page-2 {
        page-break-after: auto !important;
        break-after: auto !important;
    }
}
</style>

