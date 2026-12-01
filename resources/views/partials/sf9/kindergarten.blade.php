{{-- Kindergarten Progress Report (DepEd School Form 9) - 2 Pages --}}
<div class="sf9-kinder-wrapper">
    {{-- ============================================================== --}}
    {{-- PAGE 1: DEVELOPMENTAL COMPETENCIES CHECKLIST                   --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-kinder-page">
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
                <div class="text-title font-bold">KINDERGARTEN PROGRESS REPORT</div>
                <div class="text-sy">School Year {{ $student->schoolYear->name ?? '2026-2027' }}</div>
            </div>
            <div class="sf9-seal-col text-right">
                <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="sf9-seal-img">
            </div>
        </div>

        {{-- Student Information --}}
        <div class="sf9-kinder-bio">
            <div class="bio-row">
                <div class="bio-item flex-grow">
                    <span class="bio-lbl">Name:</span>
                    <span class="bio-val font-bold">{{ $student->full_name }}</span>
                </div>
                <div class="bio-item bio-lrn">
                    <span class="bio-lbl">LRN:</span>
                    <span class="bio-val font-mono">{{ $student->lrn ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="bio-row">
                <div class="bio-item flex-grow">
                    <span class="bio-lbl">Teacher:</span>
                    <span class="bio-val">{{ $teacherName }}</span>
                </div>
                <div class="bio-item bio-bday">
                    <span class="bio-lbl">Birthdate:</span>
                    <span class="bio-val">{{ $student->date_of_birth ? $student->date_of_birth->format('F d, Y') : 'N/A' }}</span>
                </div>
            </div>
            <div class="bio-row">
                <div class="bio-item flex-1">
                    <span class="bio-lbl">Age of the Child (Beginning of SY):</span>
                    <span class="bio-val">Years <u>{{ $student->date_of_birth ? $student->date_of_birth->age : ($student->age_upon_enrollment ?? '5') }}</u>; Months <u>0</u></span>
                </div>
                <div class="bio-item flex-1 text-right">
                    <span class="bio-lbl">Age of the Child (End of SY):</span>
                    <span class="bio-val">Years <u>{{ $student->date_of_birth ? $student->date_of_birth->age + 1 : 6 }}</u>; Months <u>0</u></span>
                </div>
            </div>
        </div>

        {{-- Intro Note --}}
        <div class="sf9-kinder-intro">
            This progress report informs parents about their child’s learning achievements based on the Kindergarten Curriculum Guide. It provides a summary of the child’s performance and indicates his/her level of progress across different developmental domains every term. This also helps determine on whether additional time and follow-up support are needed for the child to achieve the expected competencies. Each competency is marked as: <strong>BG</strong> – Beginning, <strong>DV</strong> – Developing, and <strong>CO</strong> – Consistent.
        </div>

        {{-- 2-Column Competencies Checklist --}}
        <div class="sf9-checklist-grid">
            {{-- Left Column: Domains I, II, III --}}
            <div class="checklist-col">
                <table class="sf9-checklist-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="th-num">#</th>
                            <th rowspan="2" class="th-comp">Competency</th>
                            <th colspan="3" class="th-rating">Rating</th>
                        </tr>
                        <tr class="th-terms">
                            <th>T1</th>
                            <th>T2</th>
                            <th>T3</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="tr-domain"><td colspan="5">I. Sensory Perceptual and Motor Development</td></tr>
                        <tr><td class="text-center">1</td><td>Identifies external body parts and their functions</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">2</td><td>Identifies ways to care for and protects one’s body</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">3</td><td>Demonstrates gross motor skills (locomotor, non-locomotor)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">4</td><td>Moves body parts as directed</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">5</td><td>Demonstrates fine motor skills (tearing, cutting, ripping, molding with playdough)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-domain"><td colspan="5">II. Socio-emotional Development</td></tr>
                        <tr><td class="text-center">1</td><td>Identifies and expresses feelings in appropriate ways</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">2</td><td>Recognizes respect feelings of others</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">3</td><td>Expresses needs and preferences</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">4</td><td>Behaves appropriately in different situations</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">5</td><td>Participates in classroom routines and activities</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">6</td><td>Follows classroom and school rules</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">7</td><td>Fulfills classroom responsibilities</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-domain"><td colspan="5">III. Cognitive Development</td></tr>
                        <tr><td class="text-center">1</td><td>Identifies attributes of objects (color, shape, size)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">2</td><td>Matches objects based on attributes</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">3</td><td>Describes objects based on attributes (shape, color, taste, texture)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">4</td><td>Classifies objects by a single attribute (color, shape, size)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">5</td><td>Reclassifies objects according to multiple attributes</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">6</td><td>Arranges objects according to specific attributes</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">7</td><td>Recognizes, extends and create patterns using concrete objects</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">8</td><td>Measures size, length, capacity and mass of objects using non-standard measuring tools</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">9</td><td>Identifies position of objects (in, on, over, under, top, bottom)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">10</td><td>Compares quantities of objects (more/less)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">11</td><td>Counts with one-to-one correspondence</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">12</td><td>Recognizes numerals</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">13</td><td>Matches numerals to objects</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">14</td><td>Adds and subtracts using concrete objects</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">15</td><td>Recognizes clock as measure of time (hours and minutes)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">16</td><td>Shows awareness and care for the natural and physical environment</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">17</td><td>Talks about participation in cultural and religious activities</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">18</td><td>Shows awareness of the importance of caring for the natural and physical environment through simple practices (e.g., sorting trash, helping to clean up)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">19</td><td>Predicts outcomes in familiar stories read aloud in class</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">20</td><td>Suggests solutions to problems in class activities and stories read aloud in class</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                    </tbody>
                </table>
            </div>

            {{-- Right Column: Domain IV --}}
            <div class="checklist-col">
                <table class="sf9-checklist-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="th-num">#</th>
                            <th rowspan="2" class="th-comp">Competency</th>
                            <th colspan="3" class="th-rating">Rating</th>
                        </tr>
                        <tr class="th-terms">
                            <th>T1</th>
                            <th>T2</th>
                            <th>T3</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="tr-domain"><td colspan="5">IV. Language, Literacy, and Communication Development</td></tr>
                        <tr class="tr-subdomain"><td colspan="5">A. Listening and Viewing</td></tr>
                        <tr><td class="text-center">1</td><td>Identifies familiar environmental sound</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">2</td><td>Recalls what happens first, middle and end in a story</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">3</td><td>Retells story in sequence</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">4</td><td>Follows 1-2 step instructions</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">B. Sight Word Recognition</td></tr>
                        <tr><td class="text-center">5</td><td>Recognizes non-decodable words in and out of context automatically</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">6</td><td>Recognizes sight words</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">C. Speaking</td></tr>
                        <tr><td class="text-center">7</td><td>Identifies first and last name</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">8</td><td>Identifies classmates, teachers, family member</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">9</td><td>Identifies familiar objects at home, in school and in the community</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">10</td><td>Uses polite greetings and courteous expressions in varied situations</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">11</td><td>Retells personal experiences to story events</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">12</td><td>Expresses ideas and feelings using phrases and simple sentences</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">D. Reading</td></tr>
                        <tr class="tr-group"><td colspan="5"><em>Phonological/Phonemic Awareness</em></td></tr>
                        <tr><td class="text-center">13</td><td>Orally segment sounds: <br>&nbsp;&nbsp;a. syllable; <br>&nbsp;&nbsp;b. onset and rime; <br>&nbsp;&nbsp;c. phoneme by phoneme</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr class="tr-group"><td colspan="5"><em>Letter Knowledge</em></td></tr>
                        <tr><td class="text-center">14</td><td>Identifies uppercase letters</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">15</td><td>Identifies lowercase letters</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">16</td><td>Matches upper and lowercase letters</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr class="tr-group"><td colspan="5"><em>Letter Sound Relationship</em></td></tr>
                        <tr><td class="text-center">17</td><td>Identifies letter sounds</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">18</td><td>Matches letters and their corresponding sounds</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">E. Comprehension</td></tr>
                        <tr><td class="text-center">19</td><td>Uses a variety of strategies to gain meaning of leveled texts</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">20</td><td>Uses print and illustrations to make meaning</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">F. Concepts of Print</td></tr>
                        <tr><td class="text-center">21</td><td>Demonstrates book handling skills</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">22</td><td>Distinguishes between letters, words, and sentences</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">23</td><td>Demonstrates awareness of print (left to right and top to bottom)</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>

                        <tr class="tr-subdomain"><td colspan="5">G. Writing</td></tr>
                        <tr><td class="text-center">24</td><td>Traces/draws/copies shapes, designs, pictures</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">25</td><td>Traces/copies/writes name, words</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">26</td><td>Writes uppercase and lowercase letters</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">27</td><td>Spells sight words</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                        <tr><td class="text-center">28</td><td>Spells simple words phonetically</td><td class="chk"></td><td class="chk"></td><td class="chk"></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- PAGE 2: LEARNING AREAS, COMMENTS, ATTENDANCE & TRANSFER        --}}
    {{-- ============================================================== --}}
    <div class="sf9-page sf9-kinder-page sf9-page-break">
        <div class="sf9-kinder-page2-grid">
            {{-- Left Side: Teacher's Comments & Signatures --}}
            <div class="col-comments">
                <div class="comments-header">
                    <div class="font-bold">TEACHER’S COMMENTS/REMARKS</div>
                    <div class="text-italic font-sub">(Provide specific observations, strengths, and suggested interventions.)</div>
                </div>

                {{-- Term 1 --}}
                <div class="term-comment-block">
                    <div class="term-label">TERM 1 (UNANG TERMINO)</div>
                    <div class="ruled-lines">
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                    </div>
                    <div class="sig-line-row">
                        Parent’s/Guardian’s Signature: <span class="sig-blank">___________________________________________</span>
                    </div>
                </div>

                {{-- Term 2 --}}
                <div class="term-comment-block">
                    <div class="term-label">TERM 2 (IKALAWANG TERMINO)</div>
                    <div class="ruled-lines">
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                    </div>
                    <div class="sig-line-row">
                        Parent’s/Guardian’s Signature: <span class="sig-blank">___________________________________________</span>
                    </div>
                </div>

                {{-- Term 3 --}}
                <div class="term-comment-block">
                    <div class="term-label">TERM 3 (IKATLONG TERMINO)</div>
                    <div class="ruled-lines">
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                        <div class="r-line"></div>
                    </div>
                    <div class="sig-line-row">
                        Parent’s/Guardian’s Signature: <span class="sig-blank">___________________________________________</span>
                    </div>
                </div>
            </div>

            {{-- Right Side: Learning Areas, Rating Scale, Attendance, Transfer --}}
            <div class="col-academics">
                {{-- Learning Areas Table --}}
                <table class="sf9-kinder-areas-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="th-area-name">LEARNING AREAS</th>
                            <th colspan="3" class="th-terms-head">TERM</th>
                            <th rowspan="2" class="th-final">FINAL<br>RATING</th>
                        </tr>
                        <tr class="th-term-nums">
                            <th>1</th>
                            <th>2</th>
                            <th>3</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $kinderSubjects = [
                                ['name' => 'BIBLE/CHRISTIAN LIVING', 'keys' => ['bible', 'christian', 'cl']],
                                ['name' => 'LANGUAGE',               'keys' => ['language', 'english', 'lang']],
                                ['name' => 'READING AND LITERACY',   'keys' => ['reading', 'literacy', 'read']],
                                ['name' => 'MATHEMATICS',            'keys' => ['math', 'mathematics', 'mth']],
                                ['name' => 'SCIENCE',                'keys' => ['science', 'sci']],
                                ['name' => 'MAKABANSA',              'keys' => ['makabansa', 'sibika']],
                                ['name' => 'GMRC',                   'keys' => ['gmrc', 'values', 'good moral']],
                                ['name' => 'WRITING',                'keys' => ['writing', 'penmanship', 'pagsulat']],
                            ];
                        @endphp
                        @foreach($kinderSubjects as $ks)
                            @php
                                $kg = $getKinderTermGrades($ks['keys']);
                            @endphp
                            <tr>
                                <td class="td-subject-title">{{ $ks['name'] }}</td>
                                <td class="td-rating-val">{{ $kg['t1'] ?? '' }}</td>
                                <td class="td-rating-val">{{ $kg['t2'] ?? '' }}</td>
                                <td class="td-rating-val">{{ $kg['t3'] ?? '' }}</td>
                                <td class="td-rating-val font-bold">{{ $kg['final'] ?? '' }}</td>
                            </tr>
                        @endforeach
                        <tr class="tr-final-avg">
                            <td class="font-bold">FINAL AVERAGE</td>
                            <td></td><td></td><td></td>
                            <td class="td-rating-val font-bold">---</td>
                        </tr>
                    </tbody>
                </table>

                {{-- Important Note --}}
                <div class="sf9-note-box">
                    <div class="note-title">IMPORTANT NOTE TO PARENTS/GUARDIANS</div>
                    <div class="note-desc">
                        This rating scale is used to record the learner’s level of attainment for each competency across developmental domains. It guides teachers in assigning ratings based on observed performance and assessment results for each term.
                    </div>
                </div>

                {{-- Rating Scale Indicators --}}
                <table class="sf9-scale-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Rating</th>
                            <th style="width: 75%;">Indicators</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-bold text-center">Consistent<br>(CO)</td>
                            <td>
                                • Always demonstrates the expected competency<br>
                                • Always participates in the different activities, works independently<br>
                                • Always performs tasks, advanced in some aspects
                            </td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">Developing<br>(DV)</td>
                            <td>
                                • Sometimes demonstrates the competency<br>
                                • Sometimes participates, minimal supervision<br>
                                • Progresses continuously in doing assigned tasks
                            </td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">Beginning<br>(BG)</td>
                            <td>
                                • Rarely demonstrates the expected competency<br>
                                • Rarely participates in class activities and/or initiates independent works<br>
                                • Shows interest in doing tasks but needs close supervision
                            </td>
                        </tr>
                    </tbody>
                </table>

                {{-- Attendance Record --}}
                <div class="sf9-section-title">ATTENDANCE RECORD</div>
                <table class="sf9-att-term-table">
                    <thead>
                        <tr>
                            <th>Term</th>
                            <th>Month</th>
                            <th>No. of Class Days</th>
                            <th>No. of Days Present</th>
                            <th>No. of Times Absent</th>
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
                            <td colspan="2" class="text-center">TOTAL</td>
                            <td>220</td><td></td><td></td>
                        </tr>
                    </tbody>
                </table>

                {{-- Certificate of Transfer --}}
                <div class="sf9-transfer-box">
                    <div class="transfer-title font-bold">CERTIFICATE OF TRANSFER</div>
                    <div class="transfer-statement">
                        This is to certify that <u>&nbsp;{{ $student->full_name }}&nbsp;</u> of <u>Christ Centered Academy of Lipa City Inc.</u> has developed the general competencies based on the Kindergarten Curriculum Guide.
                    </div>
                    <div class="transfer-sigs">
                        <div class="sig-block text-center">
                            <div class="sig-name underline font-bold">{{ $teacherName }}</div>
                            <div class="sig-role">Adviser</div>
                        </div>
                        <div class="sig-block text-center">
                            <div class="sig-name underline font-bold">MA. VENUS P. ALEJANDRO</div>
                            <div class="sig-role">School Head</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
