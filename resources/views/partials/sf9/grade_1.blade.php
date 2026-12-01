{{-- Grade 1 Learner's Performance Report (DepEd School Form 9) --}}
<div class="sf9-sheet-wrapper side-by-side">
    {{-- ============================================================== --}}
    {{-- LEFT SIDE: BIO, DEAR PARENTS & DESCRIPTIVE NARRATIVE PER TERM  --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-grade1-left">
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
                    <span class="bio-val">{{ $student->date_of_birth ? $student->date_of_birth->age : ($student->age_upon_enrollment ?? '6') }}</span>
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
                    <span class="bio-val font-bold">Grade 1</span>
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
                This report card provides a descriptive account of your child’s learning progress for each term. It highlights what your child can already do, what they are currently developing, and how they can be further supported.
            </p>
            <p>
                This report is based on varied evidence of learning, including classroom activities, observations, learner’s output, and assessments. It is designed to give a clearer and more meaningful understanding of your child’s development rather than relying on numerical or letter grades.
            </p>
        </div>

        {{-- Term-by-Term Narrative Blocks --}}
        <div class="sf9-narratives-container">
            {{-- TERM 1 --}}
            <div class="narrative-term-block">
                <div class="narrative-term-title">TERM 1 (UNANG TERMINO)</div>
                <table class="narrative-table">
                    <tr>
                        <td class="narrative-lbl-cell">What your child can do<br>(Mga Nagagawa)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                    <tr>
                        <td class="narrative-lbl-cell">What your child is learning to improve<br>(Dapat Linangin)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                </table>
                <div class="narrative-sig-row">
                    Parent’s / Guardian Signature: <span class="sig-blank">___________________________________________</span>
                </div>
            </div>

            {{-- TERM 2 --}}
            <div class="narrative-term-block">
                <div class="narrative-term-title">TERM 2 (IKALAWANG TERMINO)</div>
                <table class="narrative-table">
                    <tr>
                        <td class="narrative-lbl-cell">What your child can do<br>(Mga Nagagawa)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                    <tr>
                        <td class="narrative-lbl-cell">What your child is learning to improve<br>(Dapat Linangin)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                </table>
                <div class="narrative-sig-row">
                    Parent’s / Guardian Signature: <span class="sig-blank">___________________________________________</span>
                </div>
            </div>

            {{-- TERM 3 --}}
            <div class="narrative-term-block">
                <div class="narrative-term-title">TERM 3 (IKATLONG TERMINO)</div>
                <table class="narrative-table">
                    <tr>
                        <td class="narrative-lbl-cell">What your child can do<br>(Mga Nagagawa)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                    <tr>
                        <td class="narrative-lbl-cell">What your child is learning to improve<br>(Dapat Linangin)</td>
                        <td class="narrative-content-cell"></td>
                    </tr>
                </table>
                <div class="narrative-sig-row">
                    Parent’s / Guardian Signature: <span class="sig-blank">___________________________________________</span>
                </div>
            </div>
        </div>

        {{-- Verse Footer --}}
        <div class="sf9-verse-tagline">
            "And Jesus grew in wisdom and stature, and in favor with God and men." Luke 2:52
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- RIGHT SIDE: ACADEMIC PROGRESS, MONITORING, ATTENDANCE & TRANSFER --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-grade1-right">
        {{-- Learning Progress and Achievement --}}
        <div class="sf9-section-title font-bold">LEARNING PROGRESS AND ACHIEVEMENT</div>
        <table class="sf9-grades-table">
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
                    $g1Subjects = [
                        ['name' => 'Bible/Christian Living', 'keys' => ['bible', 'christian', 'cl']],
                        ['name' => 'Makabansa',              'keys' => ['makabansa', 'sibika']],
                        ['name' => 'Language',               'keys' => ['language', 'english', 'lang']],
                        ['name' => 'Reading and Literacy',   'keys' => ['reading', 'literacy', 'read']],
                        ['name' => 'Mathematics',            'keys' => ['math', 'mathematics', 'mth']],
                        ['name' => 'Science',                'keys' => ['science', 'sci']],
                        ['name' => 'GMRC',                   'keys' => ['gmrc', 'values', 'good moral']],
                        ['name' => 'Writing',                'keys' => ['writing', 'penmanship', 'pagsulat']],
                    ];

                    $totalFinal = 0;
                    $subjectCount = 0;
                    $t1Total = 0; $t1Count = 0;
                    $t2Total = 0; $t2Count = 0;
                    $t3Total = 0; $t3Count = 0;
                @endphp
                @foreach($g1Subjects as $s)
                    @php
                        $res = $getSubjectTermGrades($s['keys']);
                        if ($res['t1'] !== null) { $t1Total += $res['t1']; $t1Count++; }
                        if ($res['t2'] !== null) { $t2Total += $res['t2']; $t2Count++; }
                        if ($res['t3'] !== null) { $t3Total += $res['t3']; $t3Count++; }
                        if ($res['final'] !== null) { $totalFinal += $res['final']; $subjectCount++; }
                    @endphp
                    <tr>
                        <td class="td-subject-title">{{ $s['name'] }}</td>
                        <td class="td-grade-val">{{ $res['t1'] ?? '' }}</td>
                        <td class="td-grade-val">{{ $res['t2'] ?? '' }}</td>
                        <td class="td-grade-val">{{ $res['t3'] ?? '' }}</td>
                        <td class="td-grade-val font-bold">{{ $res['final'] ?? '' }}</td>
                        <td class="td-remarks-val">{{ $res['remarks'] ?? '' }}</td>
                    </tr>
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

        {{-- Important Note --}}
        <div class="sf9-g1-note">
            <div class="note-title font-bold">IMPORTANT NOTE TO PARENTS / GUARDIANS</div>
            <p>
                A detailed record of your child’s progress across specific learning competencies is attached in the succeeding pages. This includes monitoring of skills in Reading and Literacy, Language, Mathematics, Good Manners and Right Conduct, and Makabansa.
            </p>
        </div>

        {{-- Performance Level in Monitoring --}}
        <div class="sf9-table-subtitle font-bold">PERFORMANCE LEVEL IN MONITORING</div>
        <table class="sf9-monitoring-table">
            <thead>
                <tr>
                    <th style="width: 14%;">Letter Grade</th>
                    <th style="width: 28%;">Descriptor</th>
                    <th style="width: 58%;">Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center font-bold">A</td>
                    <td class="font-bold">Advancing (Namumukod-tangi)</td>
                    <td>Consistently demonstrate skills and understanding beyond expectations; applies learning independently and confidently.</td>
                </tr>
                <tr>
                    <td class="text-center font-bold">B</td>
                    <td class="font-bold">Benchmarking (Napapamalas)</td>
                    <td>Meets expected learning standards; demonstrates skills and understanding with consistency.</td>
                </tr>
                <tr>
                    <td class="text-center font-bold">C</td>
                    <td class="font-bold">Connecting (Natutungo)</td>
                    <td>Shows developing understanding and skills; requires minimal guidance.</td>
                </tr>
                <tr>
                    <td class="text-center font-bold">D</td>
                    <td class="font-bold">Developing (Napapaunlad)</td>
                    <td>Demonstrate emerging skills and understanding; requires regular guidance and support.</td>
                </tr>
                <tr>
                    <td class="text-center font-bold">E</td>
                    <td class="font-bold">Emerging (Nagsisimula)</td>
                    <td>Beginning to demonstrate basic skills; requires close supervision and targeted intervention.</td>
                </tr>
            </tbody>
        </table>

        {{-- Attendance Record --}}
        <div class="sf9-table-subtitle font-bold">ATTENDANCE RECORD</div>
        <table class="sf9-att-term-table">
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Month</th>
                    <th>No. of School Days</th>
                    <th>No of Days Present</th>
                    <th>No. of Days Absent</th>
                </tr>
            </thead>
            <tbody>
                <tr><td rowspan="4" class="text-center font-bold">1</td><td>June</td><td>18</td><td></td><td></td></tr>
                <tr><td>July</td><td>21</td><td></td><td></td></tr>
                <tr><td>August</td><td>21</td><td></td><td></td></tr>
                <tr><td>September</td><td>21</td><td></td><td></td></tr>

                <tr><td rowspan="3" class="text-center font-bold">2</td><td>October</td><td>22</td><td></td><td></td></tr>
                <tr><td>November</td><td>20</td><td></td><td></td></tr>
                <tr><td>December</td><td>15</td><td></td><td></td></tr>

                <tr><td rowspan="4" class="text-center font-bold">3</td><td>January</td><td>21</td><td></td><td></td></tr>
                <tr><td>February</td><td>20</td><td></td><td></td></tr>
                <tr><td>March</td><td>21</td><td></td><td></td></tr>
                <tr><td>April</td><td>20</td><td></td><td></td></tr>

                <tr class="font-bold tr-total">
                    <td colspan="2" class="text-center">Total</td>
                    <td>220</td><td></td><td></td>
                </tr>
            </tbody>
        </table>

        {{-- Certificate of Transfer --}}
        <div class="sf9-transfer-section">
            <div class="transfer-title font-bold">CERTIFICATE OF TRANSFER</div>
            <div class="transfer-body">
                This is to certify that <u>&nbsp;{{ $student->full_name }}&nbsp;</u> has satisfactorily completed all the learning tasks required by the Department of Education for the grade level indicated.
            </div>
            <div class="transfer-admitted-row">
                <div class="admit-col">Admitted to Grade: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u></div>
                <div class="admit-col">Eligible for Admission to Grade: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u></div>
            </div>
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
            <div class="cancel-title font-bold">CANCELLATION OF ELIGIBILITY TO TRANSFER</div>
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
