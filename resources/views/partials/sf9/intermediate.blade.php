{{-- Intermediate (Grades 4, 5 & 6) Learner's Performance Report (DepEd School Form 9) --}}
<div class="sf9-sheet-wrapper side-by-side">
    {{-- ============================================================== --}}
    {{-- LEFT SIDE: BIO, ACADEMICS, DESCRIPTORS & SCRIPTURE             --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-inter-left">
        <div class="sf9-form-tag">DepEd School Form 9</div>

        {{-- Dual-Logo Header --}}
        <div class="sf9-header-grid">
            <div class="sf9-seal-col">
                <img src="{{ asset('images/New-DepEd-Official-Seal.webp') }}" alt="DepEd Seal" class="sf9-seal-img">
            </div>
            <div class="sf9-header-center">
                <div class="text-rep">Republic of the Philippines</div>
                <div class="text-deped">Department of Education</div>
                <div class="text-region">Region IV-A</div>
                <div class="text-div">Division of Lipa City</div>
                <div class="text-district">North District</div>
                <div class="text-school">Christ Centered Academy of Lipa City Inc.</div>
                <div class="text-title font-bold">LEARNER’S PERFORMANCE REPORT</div>
                <div class="text-sy">School Year {{ $student->schoolYear->name ?? '2026-2027' }}</div>
            </div>
            <div class="sf9-seal-col text-right">
                <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="sf9-seal-img">
            </div>
        </div>

        {{-- Student Information --}}
        <div class="sf9-student-bio">
            <div class="bio-row">
                <div class="bio-item flex-2">
                    <span class="bio-lbl">Name:</span>
                    <span class="bio-val font-bold">{{ $student->full_name }}</span>
                </div>
                <div class="bio-item flex-1">
                    <span class="bio-lbl">Age:</span>
                    <span class="bio-val">{{ $student->date_of_birth ? $student->date_of_birth->age : ($student->age_upon_enrollment ?? '10') }}</span>
                </div>
                <div class="bio-item flex-1">
                    <span class="bio-lbl">Sex:</span>
                    <span class="bio-val">{{ ucfirst($student->gender ?? 'Male') }}</span>
                </div>
            </div>
            <div class="bio-row">
                <div class="bio-item flex-2">
                    <span class="bio-lbl">Learner Reference No. (LRN):</span>
                    <span class="bio-val font-mono">{{ $student->lrn ?? 'N/A' }}</span>
                </div>
                <div class="bio-item flex-1">
                    <span class="bio-lbl">Grade:</span>
                    <span class="bio-val font-bold">{{ $gradeDisplay ?? $student->grade_level }}</span>
                </div>
            </div>
            <div class="bio-row">
                <div class="bio-item flex-1">
                    <span class="bio-lbl">Teacher/Adviser:</span>
                    <span class="bio-val font-bold">{{ $teacherName }}</span>
                </div>
            </div>
        </div>

        {{-- Dear Parents / Guardian --}}
        <div class="sf9-dear-parents">
            <div class="font-bold">Dear Parents/Guardian;</div>
            <p>
                This Performance Report shows the ability and progress your child has made in the different learning areas as well as his/her development in character in every term.
            </p>
            <p>
                The school welcomes you should you desire to know more about your child’s progress and to confer with us of any follow-up your child may need.
            </p>
        </div>

        {{-- Learning Progress and Achievement Table --}}
        <div class="sf9-section-title font-bold text-center">LEARNER’S PROGRESS AND ACHIEVEMENT</div>
        <table class="sf9-grades-table sf9-intermediate-table">
            <thead>
                <tr>
                    <th rowspan="2" class="th-subject">Learning Areas</th>
                    <th colspan="3" class="th-term-head">TERM</th>
                    <th rowspan="2" class="th-final">Final<br>Grades</th>
                    <th rowspan="2" class="th-remarks">Remarks</th>
                </tr>
                <tr class="th-term-sub">
                    <th>1</th>
                    <th>2</th>
                    <th>3</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $interCurriculum = [
                        ['name' => 'Bible/Christian Living', 'keys' => ['bible', 'christian', 'cl']],
                        ['name' => 'Filipino',               'keys' => ['filipino', 'fil']],
                        ['name' => 'English',                'keys' => ['english', 'eng']],
                        ['name' => 'Mathematics',            'keys' => ['math', 'mathematics', 'mth']],
                        ['name' => 'Science',                'keys' => ['science', 'sci']],
                        ['name' => 'Araling Panlipunan',     'keys' => ['araling', 'panlipunan', 'ap']],
                        ['name' => 'GMRC',                   'keys' => ['gmrc', 'values', 'good moral', 'esp']],
                        ['name' => 'EPP/TLE',                'keys' => ['epp', 'tle', 'technology', 'livelihood']],
                        [
                            'name' => 'MAPEH',
                            'is_parent' => true,
                            'keys' => ['mapeh'],
                            'children' => [
                                ['name' => 'Music and Arts',                 'keys' => ['music', 'art', 'arts', 'musika', 'sining']],
                                ['name' => 'Physical Education and Health',  'keys' => ['physical', 'pe', 'p.e.', 'health', 'kalusugan']],
                            ]
                        ],
                        ['name' => 'Writing',                'keys' => ['writing', 'penmanship', 'pagsulat']],
                    ];

                    $totalFinal = 0;
                    $subjectCount = 0;
                    $t1Total = 0; $t1Count = 0;
                    $t2Total = 0; $t2Count = 0;
                    $t3Total = 0; $t3Count = 0;
                @endphp

                @foreach($interCurriculum as $item)
                    @if(isset($item['is_parent']) && $item['is_parent'])
                        {{-- MAPEH Parent Row & Components --}}
                        @php
                            $directMapeh = $getSubjectTermGrades($item['keys']);
                            $childResults = [];
                            foreach ($item['children'] as $child) {
                                $childResults[$child['name']] = $getSubjectTermGrades($child['keys']);
                            }

                            $cT1 = array_filter(array_column($childResults, 't1'), fn($v) => $v !== null);
                            $cT2 = array_filter(array_column($childResults, 't2'), fn($v) => $v !== null);
                            $cT3 = array_filter(array_column($childResults, 't3'), fn($v) => $v !== null);

                            $mapehT1 = count($cT1) > 0 ? round(array_sum($cT1)/count($cT1)) : $directMapeh['t1'];
                            $mapehT2 = count($cT2) > 0 ? round(array_sum($cT2)/count($cT2)) : $directMapeh['t2'];
                            $mapehT3 = count($cT3) > 0 ? round(array_sum($cT3)/count($cT3)) : $directMapeh['t3'];

                            $mapehValid = array_filter([$mapehT1, $mapehT2, $mapehT3], fn($v) => $v !== null);
                            $mapehFinal = count($mapehValid) > 0 ? round(array_sum($mapehValid)/count($mapehValid)) : null;

                            if ($mapehFinal !== null) {
                                $totalFinal += $mapehFinal;
                                $subjectCount++;
                            }
                            if ($mapehT1 !== null) { $t1Total += $mapehT1; $t1Count++; }
                            if ($mapehT2 !== null) { $t2Total += $mapehT2; $t2Count++; }
                            if ($mapehT3 !== null) { $t3Total += $mapehT3; $t3Count++; }
                        @endphp
                        {{-- Parent MAPEH Row --}}
                        <tr class="tr-parent-mapeh">
                            <td class="td-subject-title font-bold">{{ $item['name'] }}</td>
                            <td class="td-grade-val font-bold">{{ $mapehT1 !== null ? $mapehT1 : '' }}</td>
                            <td class="td-grade-val font-bold">{{ $mapehT2 !== null ? $mapehT2 : '' }}</td>
                            <td class="td-grade-val font-bold">{{ $mapehT3 !== null ? $mapehT3 : '' }}</td>
                            <td class="td-grade-val font-bold">{{ $mapehFinal !== null ? $mapehFinal : '' }}</td>
                            <td class="td-remarks-val font-bold">{{ $mapehFinal !== null ? ($mapehFinal >= 75 ? 'Passed' : 'Failed') : '' }}</td>
                        </tr>
                        {{-- Child Sub-rows --}}
                        @foreach($item['children'] as $child)
                            @php $cg = $childResults[$child['name']]; @endphp
                            <tr class="tr-child-mapeh">
                                <td class="td-subject-title td-sub-indent">{{ $child['name'] }}</td>
                                <td class="td-grade-val">{{ $cg['t1'] !== null ? $cg['t1'] : '' }}</td>
                                <td class="td-grade-val">{{ $cg['t2'] !== null ? $cg['t2'] : '' }}</td>
                                <td class="td-grade-val">{{ $cg['t3'] !== null ? $cg['t3'] : '' }}</td>
                                <td class="td-grade-val font-bold">{{ $cg['final'] !== null ? $cg['final'] : '' }}</td>
                                <td class="td-remarks-val">{{ $cg['remarks'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    @else
                        @php
                            $res = $getSubjectTermGrades($item['keys']);
                            if ($res['t1'] !== null) { $t1Total += $res['t1']; $t1Count++; }
                            if ($res['t2'] !== null) { $t2Total += $res['t2']; $t2Count++; }
                            if ($res['t3'] !== null) { $t3Total += $res['t3']; $t3Count++; }
                            if ($res['final'] !== null) { $totalFinal += $res['final']; $subjectCount++; }
                        @endphp
                        <tr>
                            <td class="td-subject-title">{{ $item['name'] }}</td>
                            <td class="td-grade-val">{{ $res['t1'] ?? '' }}</td>
                            <td class="td-grade-val">{{ $res['t2'] ?? '' }}</td>
                            <td class="td-grade-val">{{ $res['t3'] ?? '' }}</td>
                            <td class="td-grade-val font-bold">{{ $res['final'] ?? '' }}</td>
                            <td class="td-remarks-val">{{ $res['remarks'] ?? '' }}</td>
                        </tr>
                    @endif
                @endforeach

                @php
                    $genAvg = $subjectCount > 0 ? round($totalFinal / $subjectCount) : null;
                @endphp
                <tr class="tr-gen-avg">
                    <td class="td-avg-system">
                        <span class="avg-hint">Grading System: Averaging</span>
                        <span class="avg-label font-bold">General Average</span>
                    </td>
                    <td></td><td></td><td></td>
                    <td class="td-grade-val font-bold">{{ $genAvg ?? '' }}</td>
                    <td class="td-remarks-val font-bold">{{ $genAvg !== null ? ($genAvg >= 75 ? 'PASSED' : 'FAILED') : '' }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Performance Descriptors Table --}}
        <div class="sf9-table-subtitle font-bold text-center">PERFORMANCE DESCRIPTORS</div>
        <table class="sf9-descriptors-table">
            <thead>
                <tr>
                    <th style="width: 32%;">Grading Scale</th>
                    <th style="width: 40%;">Descriptors</th>
                    <th style="width: 28%;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <tr><td class="text-center font-bold">90-100</td><td>Advancing</td><td class="text-center">Passed</td></tr>
                <tr><td class="text-center font-bold">80-89</td><td>Benchmarking</td><td class="text-center">Passed</td></tr>
                <tr><td class="text-center font-bold">75-79</td><td>Connecting</td><td class="text-center">Passed</td></tr>
                <tr><td class="text-center font-bold">65-74</td><td>Developing</td><td class="text-center text-danger">Failed</td></tr>
                <tr><td class="text-center font-bold">0-64</td><td>Emerging</td><td class="text-center text-danger">Failed</td></tr>
            </tbody>
        </table>

        {{-- Verse Footer --}}
        <div class="sf9-verse-tagline">
            "And Jesus grew in wisdom and stature, and in favor with God and men." Luke 2:52
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- RIGHT SIDE: ATTENDANCE, COMMENTS, SIGNATURES & TRANSFER        --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-inter-right">
        {{-- Attendance Record --}}
        <div class="sf9-section-title font-bold text-center">ATTENDANCE RECORD</div>
        <table class="sf9-attendance-horiz-table">
            <thead>
                <tr>
                    <th class="th-month-lbl">Month</th>
                    <th>Jun</th>
                    <th>Jul</th>
                    <th>Aug</th>
                    <th>Sep</th>
                    <th>Oct</th>
                    <th>Nov</th>
                    <th>Dec</th>
                    <th>Jan</th>
                    <th>Feb</th>
                    <th>Mar</th>
                    <th>Apr</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="td-att-row-lbl">No. of Class Days</td>
                    <td>18</td><td>21</td><td>21</td><td>21</td><td>22</td><td>20</td><td>15</td><td>21</td><td>20</td><td>21</td><td>20</td><td>220</td>
                </tr>
                <tr>
                    <td class="td-att-row-lbl">No. of Days Present</td>
                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
                <tr>
                    <td class="td-att-row-lbl">No. of Days Absent</td>
                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            </tbody>
        </table>

        {{-- Teacher's Comments/Remarks --}}
        <div class="sf9-section-title font-bold text-center">TEACHER’S COMMENTS/REMARKS</div>
        <div class="sf9-comments-container">
            <div class="comment-box-term">
                <div class="comment-term-label font-bold">Term 1</div>
                <div class="comment-content-area"></div>
            </div>
            <div class="comment-box-term">
                <div class="comment-term-label font-bold">Term 2</div>
                <div class="comment-content-area"></div>
            </div>
            <div class="comment-box-term">
                <div class="comment-term-label font-bold">Term 3</div>
                <div class="comment-content-area"></div>
            </div>
        </div>

        {{-- Parent's / Guardian's Signature --}}
        <div class="sf9-parent-sigs">
            <div class="sig-title font-bold text-center">PARENTS / GUARDIAN’S SIGNATURE</div>
            <div class="sig-lines-list">
                <div class="sig-item-row">
                    <span class="sig-term-lbl font-bold">Term 1</span>
                    <span class="sig-line-blank">__________________________________________________________________</span>
                </div>
                <div class="sig-item-row">
                    <span class="sig-term-lbl font-bold">Term 2</span>
                    <span class="sig-line-blank">__________________________________________________________________</span>
                </div>
                <div class="sig-item-row">
                    <span class="sig-term-lbl font-bold">Term 3</span>
                    <span class="sig-line-blank">__________________________________________________________________</span>
                </div>
            </div>
        </div>

        {{-- Certificate of Transfer --}}
        <div class="sf9-transfer-section">
            <div class="transfer-title font-bold text-center">CERTIFICATE OF TRANSFER</div>
            <div class="transfer-body">
                This is to certify that <u>&nbsp;{{ $student->full_name }}&nbsp;</u> has satisfactorily completed all the learning tasks required by the Department of Education for the grade level indicated.
            </div>
            <div class="transfer-admitted-row">
                <div class="admit-col">Admitted to Grade: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u></div>
                <div class="admit-col">Eligible for Admission to Grade: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u></div>
            </div>
            <div class="transfer-approve-lbl">Approve:</div>
            <div class="transfer-sigs-row">
                <div class="sig-col text-center">
                    <div class="sig-name underline font-bold">MA. VENUS P. ALEJANDRO</div>
                    <div class="sig-title">School Head</div>
                </div>
                <div class="sig-col text-center">
                    <div class="sig-name underline font-bold">{{ $teacherName }}</div>
                    <div class="sig-title">Adviser</div>
                </div>
            </div>
        </div>

        {{-- Cancellation of Eligibility --}}
        <div class="sf9-cancellation-section">
            <div class="cancel-title font-bold text-center">CANCELLATION OF ELIGIBILITY TO TRANSFER</div>
            <div class="cancel-fields">
                <span>Admitted in: __________________________________________________</span>
                <span>Date: ____________________</span>
            </div>
            <div class="cancel-head-sig text-center">
                <div class="sig-blank">___________________________________________</div>
                <div class="sig-title">School Head</div>
            </div>
        </div>
    </div>
</div>
