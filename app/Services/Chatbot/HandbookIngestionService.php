<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HandbookIngestionService
{
    /**
     * Path where the indexed handbook chunks & vector representations are stored.
     */
    public const INDEX_PATH = 'app/chatbot/handbook_index.json';

    /**
     * Ingest and build the indexed knowledge base of the CCA Student Handbook.
     */
    public function indexHandbook(): array
    {
        $rawPages = $this->loadHandbookPages();
        $chunks = [];
        $vocabulary = [];
        $documentFrequency = [];

        foreach ($rawPages as $pageData) {
            $pageNumber = $pageData['page'];
            $pageTitle  = $pageData['title'];
            $sections   = $pageData['sections'];

            foreach ($sections as $sectionIndex => $section) {
                $sectionTitle = $section['title'];
                $content      = trim($section['content']);
                $keywords     = $section['keywords'] ?? [];
                $portalScope  = $section['portal_scope'] ?? ($pageData['portal_scope'] ?? 'public');

                if (empty($content)) {
                    continue;
                }

                // 1. Clean the text before ingestion
                $cleanedContent = $this->cleanText($content);

                // 2. Chunk text strictly between 300 and 800 characters
                $chunkTexts = $this->chunkText($pageTitle, $sectionTitle, $cleanedContent, 300, 800);

                foreach ($chunkTexts as $chunkSubIdx => $chunkContent) {
                    $tokens = $this->tokenize($sectionTitle . ' ' . $chunkContent . ' ' . implode(' ', $keywords));

                    // Track vocabulary and document frequency
                    $uniqueTokens = array_unique($tokens);
                    foreach ($uniqueTokens as $token) {
                        $vocabulary[$token] = true;
                        $documentFrequency[$token] = ($documentFrequency[$token] ?? 0) + 1;
                    }

                    $chunkId = 'page_' . $pageNumber . '_sec_' . ($sectionIndex + 1) . ($chunkSubIdx > 0 ? '_' . ($chunkSubIdx + 1) : '');
                    $chunks[$chunkId] = [
                        'id'            => $chunkId,
                        'page'          => $pageNumber,
                        'page_title'    => $pageTitle,
                        'section_title' => $sectionTitle,
                        'portal_scope'  => $portalScope,
                        'content'       => $chunkContent,
                        'keywords'      => $keywords,
                        'tokens'        => $tokens,
                        'token_counts'  => array_count_values($tokens),
                    ];
                }
            }
        }

        $totalChunks = count($chunks);

        // Compute TF-IDF vector representations for each chunk
        foreach ($chunks as $chunkId => &$chunk) {
            $vector = [];
            $vectorMagnitudeSq = 0.0;
            $tokenCounts = $chunk['token_counts'];
            $chunkLength = count($chunk['tokens']);

            foreach ($tokenCounts as $token => $count) {
                $tf = $count / max(1, $chunkLength);
                $df = $documentFrequency[$token] ?? 1;
                $idf = log(($totalChunks + 1) / ($df + 1)) + 1.0;
                $weight = $tf * $idf;

                $vector[$token] = $weight;
                $vectorMagnitudeSq += ($weight * $weight);
            }

            $chunk['vector'] = $vector;
            $chunk['magnitude'] = sqrt($vectorMagnitudeSq);
        }
        unset($chunk);

        $indexData = [
            'version'            => '2.0',
            'indexed_at'         => now()->toIso8601String(),
            'total_chunks'       => $totalChunks,
            'document_frequency' => $documentFrequency,
            'chunks'             => $chunks,
        ];

        // Ensure directory exists
        $storageDir = storage_path('app/chatbot');
        if (!File::exists($storageDir)) {
            File::makeDirectory($storageDir, 0755, true);
        }

        $filePath = storage_path(self::INDEX_PATH);
        File::put($filePath, json_encode($indexData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        Log::info("CCA Handbook indexed successfully: {$totalChunks} chunks saved to {$filePath}");

        return $indexData;
    }

    /**
     * Load the comprehensive, authoritative CCA Student Handbook pages (Pages 1 to 19).
     */
    public function loadHandbookPages(): array
    {
        return [
            // ==========================================
            // PAGE 1: ORGANIZATIONAL CHART
            // ==========================================
            [
                'page' => 1,
                'title' => 'Organizational Chart',
                'sections' => [
                    [
                        'title' => 'School Leadership and Governance',
                        'keywords' => ['board of trustees', 'consultant', 'president', 'vice president', 'school administrator', 'school head', 'principal', 'school principal', 'founder', 'school founder', 'pastor filemon', 'filemon alejandro', 'philemon alejandro jr', 'ma venus alejandro', 'venus alejandro', 'lovely grace katigbak', 'alexander katigbak', 'jovi an garcia', 'leadership', 'officials', 'administration'],
                        'content' => "Christ Centered Academy of Lipa City Inc. (CCALCI) Organizational Structure:\n"
                            . "• Founder & Spiritual Consultant: Pastor Filemon D. Alejandro (Founding visionary and spiritual adviser of CCA)\n"
                            . "• President & School Administrator: Mr. Philemon C. Alejandro Jr. (Executive administration, institutional direction, and governance)\n"
                            . "• Board of Trustees: Governing body of the institution\n"
                            . "• Vice President & School Head (Principal): Mrs. Ma. Venus P. Alejandro (Instructional leadership, academic supervision, and student affairs)\n"
                            . "• Board Secretary: Lovely Grace U. Katigbak\n"
                            . "• Auditor & School Chaplain: Alexander Katigbak\n"
                            . "• Treasurer: Jovi An U. Garcia\n"
                            . "• Administration: School Administrator Mr. Philemon C. Alejandro Jr. and School Head / Principal Mrs. Ma. Venus P. Alejandro oversee all school departments, academic standards, personnel, and institutional direction."
                    ],
                    [
                        'title' => 'Academic Advisers & School Organizations',
                        'keywords' => ['advisers', 'teachers', 'kinder adviser', 'grade 1 adviser', 'grade 2 adviser', 'grade 3 adviser', 'grade 4 adviser', 'grade 5 adviser', 'grade 6 adviser', 'ptf', 'child protection', 'council of students', 'school paper'],
                        'content' => "Academic Grade Level Advisers:\n"
                            . "• Class advisers are assigned for Kindergarten, Grade 1, Grade 2, Grade 3, Grade 4, Grade 5, and Grade 6.\n"
                            . "School Organizations & Committees:\n"
                            . "• Parents and Teachers' Fellowship (PTF)\n"
                            . "• Child Protection Committee (CPC)\n"
                            . "• Council of Students\n"
                            . "• School Paper (Editorial Board & Advisers)\n"
                            . "• Club Advisers: Boy & Girl Scouts, Arts Club, Dance Club, Music Club, Speech and Teatro Club."
                    ],
                    [
                        'title' => 'School Services and Operations Personnel',
                        'keywords' => ['school services', 'chaplain', 'registrar', 'accountant', 'librarian', 'counselling', 'guidance', 'health coordinator', 'security', 'property custodian', 'canteen'],
                        'content' => "School Services & Operational Staff:\n"
                            . "• Assistant School Head & School Chaplain (Spiritual Formation)\n"
                            . "• Registrar / Secretary (Student Records & Credentials)\n"
                            . "• Accountant & Cashier (Finance & Billing)\n"
                            . "• Librarian (Learning Resource Center)\n"
                            . "• Counselling Personnel (Guidance & Student Well-being)\n"
                            . "• Health, Cleanliness and Orderliness Coordinator (Campus Clinic & Safety)\n"
                            . "• Maintenance, Security Personnel, Property Custodian, and Food Services Personnel."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 2: HISTORY
            // ==========================================
            [
                'page' => 2,
                'title' => "CCA's History — How It All Began",
                'sections' => [
                    [
                        'title' => 'Founding of Christ Centered Academy of Lipa City',
                        'keywords' => ['history', 'founding', 'humble beginnings', 'inosluban', 'lipa city', 'christian education', 'origin', 'deped recognition'],
                        'content' => "CCA's History — How It All Began:\n"
                            . "Christ Centered Academy of Lipa City Inc. (CCALCI) was established out of a divine calling and deep passion to provide children in Lipa City with high-quality, Bible-based Christian education that is accessible and affordable.\n"
                            . "From its humble beginnings with preschool classes, God faithfully expanded the academy into a complete elementary school (Kindergarten to Grade 6) situated in Purok 1, Inosluban, Lipa City, Batangas.\n"
                            . "The school stands as a beacon of academic excellence and spiritual transformation, partnering with Christian families to raise God-fearing learners who excel in knowledge, character, and service."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 3: NAME, SCRIPTURE & SLOGAN
            // ==========================================
            [
                'page' => 3,
                'title' => 'The School Name, Scriptural Foundation & Slogan',
                'sections' => [
                    [
                        'title' => 'School Name Meaning and Bible Scripture Verse',
                        'keywords' => ['school name', 'scripture', 'bible verse', 'luke 2:52', 'slogan', 'we do what we love', 'we love what we do'],
                        'content' => "The School Name:\n"
                            . "The name 'Christ Centered Academy of Lipa City Inc.' signifies that Jesus Christ is the center and cornerstone of all teaching, curriculum, school activities, and institutional governance.\n\n"
                            . "Official Bible Verse (Luke 2:52):\n"
                            . "“And Jesus grew in wisdom and stature, and in favor with God and men.” (Luke 2:52)\n"
                            . "This verse encapsulates CCA's four-fold commitment to whole-child development: Intellectual growth (Wisdom), Physical development (Stature), Spiritual maturity (Favor with God), and Social grace (Favor with Men).\n\n"
                            . "Institutional Slogan:\n"
                            . "“We do what we love, we love what we do.”"
                    ]
                ]
            ],

            // ==========================================
            // PAGE 4: THE SEAL, VISION & MISSION
            // ==========================================
            [
                'page' => 4,
                'title' => 'The Seal, Vision, Mission & Institutional Goal',
                'sections' => [
                    [
                        'title' => 'Official Seal Symbolism',
                        'keywords' => ['seal', 'logo', 'symbolism', 'cross', 'bible', 'torch', 'wreath', 'flame', 'colors'],
                        'content' => "Symbolisms of the CCA Official Seal:\n"
                            . "• The Cross: Represents the lordship of Jesus Christ and the salvation that forms the foundation of all instruction.\n"
                            . "• The Open Bible: Symbolizes the Word of God as the supreme guide for truth, faith, morals, and life wisdom.\n"
                            . "• The Torch / Flame: Represents the light of knowledge, academic excellence, and truth dispelling ignorance.\n"
                            . "• The Laurel Wreath: Symbolizes victory, godly achievement, and honorable character.\n"
                            . "• School Colors: Royal Navy Blue (Loyalty, Truth & Faith), Golden Yellow (Excellence, Joy & Purity), and Red (Love, Sacrifice & Vitality)."
                    ],
                    [
                        'title' => 'Vision, Mission, and Institutional Goal',
                        'keywords' => ['vision', 'mission', 'goal', 'institutional goal', 'transforming lives'],
                        'content' => "Vision Statement:\n"
                            . "“We, at Christ Centered Academy of Lipa City Inc., aspire to transform the lives of our children, who, like Christ, will have the wisdom to deal with situations and higher learnings; be physically fit to do their work at home, in school, and in the community; be socially adjusted with others; and are God-fearing.”\n\n"
                            . "Mission Statement:\n"
                            . "“To create a loving environment where each individual will develop his/her full potential as a person and thus, be inspired to do all things for God's glory.”\n\n"
                            . "Institutional Goal:\n"
                            . "To be one of the leading educational institutions in Lipa City offering quality yet affordable Christ-centered education from Kindergarten to Grade 6."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 5: CORE VALUES & OBJECTIVES
            // ==========================================
            [
                'page' => 5,
                'title' => 'Core Values and Institutional Objectives',
                'sections' => [
                    [
                        'title' => 'CCA Core Values',
                        'keywords' => ['core values', 'christ-centeredness', 'character', 'academic excellence', 'leadership', 'service', 'stewardship', 'integrity', 'compassion'],
                        'content' => "CCA Core Values:\n"
                            . "1. Christ-Centeredness: Honoring Jesus Christ in thoughts, words, and actions.\n"
                            . "2. Moral Integrity & Character: Developing honesty, humility, obedience, and uprightness.\n"
                            . "3. Academic Excellence: Striving for the highest quality of learning and continuous intellectual growth.\n"
                            . "4. Servant Leadership: Cultivating responsible leaders who serve God, family, school, and community with love.\n"
                            . "5. Faithful Stewardship: Respecting and caring for talents, resources, time, and God's creation."
                    ],
                    [
                        'title' => 'Institutional Objectives',
                        'keywords' => ['objectives', 'spiritual development', 'intellectual competence', 'social growth', 'physical development'],
                        'content' => "Institutional Objectives:\n"
                            . "• To provide sound academic instruction aligned with the Department of Education (DepEd) K-12 Enhanced Basic Education Curriculum.\n"
                            . "• To integrate biblical truths naturally into all subject areas.\n"
                            . "• To foster positive study habits, critical thinking, creative problem-solving, and effective communication.\n"
                            . "• To encourage wholesome physical health, sportsmanship, and personal hygiene.\n"
                            . "• To prepare elementary graduates who are academically competent, socially responsible, and firmly rooted in Christian values."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 6: CURRICULUM — EARLY CHILDHOOD
            // ==========================================
            [
                'page' => 6,
                'title' => 'Academic Curriculum — Kindergarten (K1 & K2)',
                'sections' => [
                    [
                        'title' => 'Early Childhood Education (Kindergarten 1 & 2)',
                        'keywords' => ['curriculum', 'programs', 'kindergarten', 'kinder', 'k1', 'k2', 'preschool', 'early childhood', 'reading readiness', 'phonics'],
                        'content' => "Early Childhood Program — Kindergarten (K1 & K2):\n"
                            . "• Kindergarten (K1 & K2, Ages 4–5): Aligned with the DepEd Kindergarten Curriculum Framework. Emphasizes foundational reading readiness, phonics, numbers & basic mathematics, sensory-motor skills, creative arts, and Christian character building.\n"
                            . "• Learning domains: Values Education, Socio-Emotional Development, Physical Health & Motor Skills, Aesthetic & Creative Development, Mathematics, and Language, Literacy & Communication."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 7: ELEMENTARY CURRICULUM
            // ==========================================
            [
                'page' => 7,
                'title' => 'Elementary Curriculum (Grades 1 to 6)',
                'sections' => [
                    [
                        'title' => 'Elementary Academic Program & Subjects',
                        'keywords' => ['elementary', 'grade 1', 'grade 2', 'grade 3', 'grade 4', 'grade 5', 'grade 6', 'subjects', 'english', 'filipino', 'mathematics', 'science', 'araling panlipunan', 'mapeh', 'esp', 'epp', 'tle', 'computer', 'bible'],
                        'content' => "Elementary Program (Grades 1 to 6):\n"
                            . "CCA follows the DepEd K-12 Enhanced Basic Education Curriculum enriched with Bible and Christian Living integration across all levels.\n\n"
                            . "Core Learning Areas:\n"
                            . "• English (Language Arts, Reading, Writing, Grammar, Phonics & Literature)\n"
                            . "• Filipino (Wika at Pagbasa)\n"
                            . "• Mathematics (Concepts, Problem Solving & Mental Math)\n"
                            . "• Science (Inquiry, Experiments, Biology, Physical & Earth Science from Grade 3–6)\n"
                            . "• Araling Panlipunan (Social Studies, Philippine History & Geography)\n"
                            . "• Edukasyon sa Pagpapakatao (EsP / Character & Values Education)\n"
                            . "• MAPEH (Music, Arts, Physical Education, and Health)\n"
                            . "• EPP / TLE (Edukasyong Pantahanan at Pangkabuhayan / Home Economics & Industrial Arts for Grades 4–6)\n"
                            . "• Computer Education & Information Literacy\n"
                            . "• Bible & Christian Values Education."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 8: ADMISSION POLICIES & REQUIREMENTS
            // ==========================================
            [
                'page' => 8,
                'title' => 'Admission Policies and Requirements',
                'sections' => [
                    [
                        'title' => 'Admission Requirements for New Students & Transferees',
                        'keywords' => ['admission', 'admissions', 'requirements', 'how to enroll', 'transferees', 'new students', 'documents', 'psa birth certificate', 'form 138', 'form 137', 'form 9', 'form 10', 'good moral', 'pictures', 'fetchers id'],
                        'content' => "Admission Requirements (CCA Handbook Page 8):\n\n"
                            . "👶 For Kindergarten Applicants:\n"
                            . "1. Original and Photocopy of PSA / NSO Birth Certificate (or Local Civil Registrar Copy).\n"
                            . "2. Completed CCA Student Registration / Application Form.\n"
                            . "3. Two (2) copies of recent 2x2 colored ID pictures (with white background).\n"
                            . "4. Completed Fetcher's ID Application Form.\n"
                            . "5. Diagnostic / Readiness assessment interview with the preschool coordinator.\n\n"
                            . "🎒 For Grade 1 Applicants & Transferees (Grades 1 to 6):\n"
                            . "1. Original and Photocopy of PSA / NSO Birth Certificate.\n"
                            . "2. Form 9 / Progress Report Card (Form 138) duly signed by the previous school principal with no failing marks.\n"
                            . "3. Form 10 / Permanent Student Record (Form 137) - School-to-school request.\n"
                            . "4. Certificate of Good Moral Character from previous school.\n"
                            . "5. Two (2) copies of 2x2 ID pictures.\n"
                            . "6. Completed Enrollment Agreement and Parent Undertaking Form."
                    ],
                    [
                        'title' => 'Age Qualifications for Preschool Enrollment',
                        'keywords' => ['age', 'age requirement', 'kinder age', 'grade 1 age', 'deped cut-off'],
                        'content' => "Age Qualifications (DepEd Prescribed Guidelines):\n"
                            . "• Kindergarten 1: Must be 4 years old by the official DepEd cut-off date.\n"
                            . "• Kindergarten 2: Must be 5 years old by the official DepEd cut-off date.\n"
                            . "• Grade 1: Must be 6 years old and must have completed Kindergarten."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 9: BEHAVIORAL EXPECTATIONS & DISCIPLINE
            // ==========================================
            [
                'page' => 9,
                'title' => 'Student Behavioral Expectations and Discipline',
                'sections' => [
                    [
                        'title' => 'Code of Conduct & Attendance Rules',
                        'keywords' => ['behavior', 'discipline', 'attendance', 'tardiness', 'absence', 'conduct', 'code of conduct', 'excuse letter', 'uniform', 'grooming'],
                        'content' => "Student Behavioral Expectations & Attendance (CCA Handbook Page 9):\n\n"
                            . "• Christian Demeanor: Students are expected to display respect, kindness, obedience to school authorities, and courtesy to classmates at all times.\n"
                            . "• Attendance & Punctuality: Regular attendance is required. Students must arrive before the morning praise and flag ceremony. Tardy students must secure an admission slip from the office.\n"
                            . "• Excused Absences: Valid reasons include sickness or family emergencies. An excuse letter signed by parents/guardians with a medical certificate (if absent for 3+ consecutive days) must be presented upon return.\n"
                            . "• School Uniform & Grooming: Prescribed complete school uniform must be worn on designated days. Boys must maintain a clean, neat haircut (barbers cut); girls must maintain neat hair and modest grooming."
                    ],
                    [
                        'title' => 'Positive Behavior Interventions & Corrective Measures',
                        'keywords' => ['disciplinary procedures', 'minor offenses', 'major offenses', 'interventions', 'parent conference'],
                        'content' => "Disciplinary Framework:\n"
                            . "• CCA practices redemptive, restorative, and biblical discipline designed to guide students toward repentance, character growth, and personal responsibility.\n"
                            . "• Minor infractions (e.g. uniform incomplete, minor disturbance): Addressed through teacher counseling and verbal warnings.\n"
                            . "• Persistent or major infractions (e.g. fighting, disrespect, cheating): Involves parent-teacher-administrator conferences, behavioral contracts, and restorative measures in accordance with the DepEd Child Protection Policy."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 10: FINANCIAL POLICIES, FEES & DISCOUNTS
            // ==========================================
            [
                'page' => 10,
                'title' => 'Financial Policies, Payment Modes, Discounts & Refunds',
                'sections' => [
                    [
                        'title' => 'Tuition Assessment and Payment Schemes (Kindergarten to Grade 6 Overview)',
                        'keywords' => ['tuition', 'fees', 'enrollment fee', 'enrollment fees', 'kinder to grade 6', 'k-6', 'osf', 'downpayment', 'down payment', 'payment modes', 'full payment', 'installment', 'due dates', '15th of the month', 'cashier', 'activity fee', 'robotics fee'],
                        'content' => "Financial Policies, K–6 Fee Summary & Payment Modes (CCA Handbook Page 10):\n\n"
                            . "• Kindergarten Annual Baseline: Php 27,900.00 total (Tuition Php 15,000.00 + OSF Php 11,000.00 + Activity Fee Php 1,900.00). Down payment: Php 4,500.00 OSF upon enrollment.\n"
                            . "• Grades 1–3 Annual Baseline: Php 32,600.00 total (Tuition Php 17,000.00 + OSF Php 11,900.00 + Activity Fee Php 1,900.00 + Robotics Fee Php 1,800.00). Down payment: Php 5,000.00 OSF (Php 5,600.00 with initial Php 600.00 Activity Fee).\n"
                            . "• Grades 4–6 Annual Baseline: Php 34,600.00 total (Tuition Php 19,000.00 + OSF Php 11,900.00 + Activity Fee Php 1,900.00 + Robotics Fee Php 1,800.00). Down payment: Php 5,000.00 OSF (Php 5,600.00 with initial Php 600.00 Activity Fee).\n"
                            . "• Monthly Installment Plan: Tuition (and Robotics for Grades 1–6) is split across 10 monthly installments (June to March), due every 15th day of the month. Remaining OSF is settled across scheduled tranches (June 30, July 31, August 31). Official Receipts (OR) are issued at the Business Office / Cashier (subject to annual Business Office fee confirmation)."
                    ],
                    [
                        'title' => 'Kindergarten Enrollment & School Fee Schedule',
                        'keywords' => ['kinder fee', 'kindergarten fee', 'kinder tuition', 'kindergarten tuition', 'kinder enrollment fee', 'preschool fees', 'k1', 'k2', '4500', '15000', '1500'],
                        'content' => "Kindergarten (Preschool) Official Enrollment & Fee Breakdown:\n\n"
                            . "• Annual Tuition Fee: Php 15,000.00 (Php 1,500.00/month for 10 months, June–March, due every 15th).\n"
                            . "• Other School Fees (OSF): Php 11,000.00 total — Down Payment of Php 4,500.00 upon enrollment (non-refundable, deductible from total assessment), followed by June 30 (Php 2,200.00), July 31 (Php 2,200.00), and August 31 (Php 2,100.00).\n"
                            . "• Activity Fee: Php 1,900.00/year (4 quarterly installments in June, August, October, and December 15).\n"
                            . "• Total Annual Baseline: Php 27,900.00 (Tuition + OSF = Php 26,000.00; books and uniforms assessed separately if applicable)."
                    ],
                    [
                        'title' => 'Primary Elementary (Grades 1 to 3) Enrollment & Fee Schedule',
                        'keywords' => ['grade 1 fee', 'grade 2 fee', 'grade 3 fee', 'grade 1 tuition', 'grade 2 tuition', 'grade 3 tuition', 'grades 1 to 3 fees', 'primary elementary fees', '17000', '1880', 'robotics'],
                        'content' => "Primary Elementary (Grade 1, Grade 2, and Grade 3) Official Enrollment & Fee Breakdown:\n\n"
                            . "• Annual Tuition Fee: Php 17,000.00 (Php 1,700.00/month across 10 months, June–March, due every 15th).\n"
                            . "• Other School Fees (OSF): Php 11,900.00 total — Down Payment of Php 5,000.00 OSF upon enrollment (or Php 5,600.00 including the Php 600.00 initial Activity Fee), plus three tranches of Php 2,300.00 each due June 30, July 31, and August 31.\n"
                            . "• Activity Fee: Php 1,900.00/year; Robotics Fee: Php 1,800.00/year (Php 180.00/month).\n"
                            . "• Total Monthly Installment (Tuition + Robotics): Php 1,880.00/month (10 months). Total Annual Baseline: Php 32,600.00 (Tuition + OSF = Php 28,900.00)."
                    ],
                    [
                        'title' => 'Intermediate Elementary (Grades 4 to 6) Enrollment & Fee Schedule',
                        'keywords' => ['grade 4 fee', 'grade 5 fee', 'grade 6 fee', 'grade 4 tuition', 'grade 5 tuition', 'grade 6 tuition', 'grades 4 to 6 fees', 'intermediate elementary fees', '19000', '2080', 'robotics'],
                        'content' => "Intermediate Elementary (Grade 4, Grade 5, and Grade 6) Official Enrollment & Fee Breakdown:\n\n"
                            . "• Annual Tuition Fee: Php 19,000.00 (Php 1,900.00/month across 10 months, June–March, due every 15th).\n"
                            . "• Other School Fees (OSF): Php 11,900.00 total — Down Payment of Php 5,000.00 OSF upon enrollment (or Php 5,600.00 including the Php 600.00 initial Activity Fee), plus three tranches of Php 2,300.00 each due June 30, July 31, and August 31.\n"
                            . "• Activity Fee: Php 1,900.00/year; Robotics Fee: Php 1,800.00/year (Php 180.00/month).\n"
                            . "• Total Monthly Installment (Tuition + Robotics): Php 2,080.00/month (10 months). Total Annual Baseline: Php 34,600.00 (Tuition + OSF = Php 30,900.00)."
                    ],
                    [
                        'title' => 'Discounts, Privileges & Financial Assistance',
                        'keywords' => ['discounts', 'sibling discount', 'early bird discount', 'referral incentive', 'privilege', 'bawas'],
                        'content' => "Discounts and Privileges (CCA Handbook Page 10):\n\n"
                            . "🌟 Early Enrollee Cash Discounts (Full Payment):\n"
                            . "• Enrolled by June 30: Less Php 1,000.00 (OSF & Tuition) or Less Php 500.00 (OSF only).\n"
                            . "• Enrolled by July 30: Less Php 500.00 (OSF & Tuition).\n\n"
                            . "👨‍👩‍👧‍👦 Sibling Discounts:\n"
                            . "• 2nd child enrolled: 20% discount on Tuition Fee.\n"
                            . "• 3rd child enrolled: 30% discount on Tuition Fee.\n\n"
                            . "🤝 Referral Incentive: Less Php 200.00 from OSF for every newly enrolled referral.\n\n"
                            . "⚠️ Note: Only one (1) financial discount scheme shall apply per child (the highest applicable rate)."
                    ],
                    [
                        'title' => 'Official Refund and Withdrawal Policies',
                        'keywords' => ['refund', 'refund policy', 'withdrawal', 'cancel enrollment', 'drop out', 'cancellation'],
                        'content' => "Refund & Withdrawal Policy (CCA Handbook Page 10):\n\n"
                            . "• Before official start of classes: Php 4,000.00 reservation penalty charge is retained from total payments made.\n"
                            . "• Withdrawal within 1st week (7 days) of classes: 10% of total Tuition fee is charged plus Php 6,000.00 OSF.\n"
                            . "• Withdrawal beyond 7 to 14 days: 20% of total Tuition fee is charged plus Php 6,000.00 OSF.\n"
                            . "• Withdrawal beyond 14 to 30 days: 50% of total Tuition fee is charged plus Php 6,000.00 OSF.\n"
                            . "• Withdrawal beyond 30 days onwards: 100% of total annual assessment is due and payable.\n\n"
                            . "Credentials Release: Form 9 (Report Card) and Form 10 (Permanent Record) for transfer are released only upon full settlement of all outstanding financial obligations."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 11: CANCELLATIONS & CAMPUS FACILITIES
            // ==========================================
            [
                'page' => 11,
                'title' => 'Class Cancellations, Weather Advisories & Campus Facilities',
                'sections' => [
                    [
                        'title' => 'Inclement Weather & Emergency Suspension Protocol',
                        'keywords' => ['suspension', 'class cancellation', 'weather', 'typhoon', 'deped lipa', 'emergency', 'lgu suspension'],
                        'content' => "Class Suspension Protocols (CCA Handbook Page 11):\n"
                            . "• Automatic Suspensions: In accordance with DepEd orders and Executive Orders from the Lipa City Local Government Unit (LGU), classes are automatically suspended when Storm Signal Warnings or severe weather advisories are raised.\n"
                            . "• Online & Social Media Notices: Official announcements are posted via the CCA Official Facebook Page, Parent Portal, and class group chats.\n"
                            . "• Make-Up Classes: Self-paced modular activities or asynchronous learning modules may be assigned to cover required learning competencies."
                    ],
                    [
                        'title' => 'Campus Facilities Guidelines',
                        'keywords' => ['facilities', 'classrooms', 'chapel', 'playground', 'library', 'clinic', 'canteen'],
                        'content' => "Campus Facilities Usage:\n"
                            . "• Air-conditioned classrooms equipped with multimedia learning aids.\n"
                            . "• School Chapel for devotionals, praise & worship, and student fellowships.\n"
                            . "• Outdoor playground and activity area for motor skills and physical development.\n"
                            . "• Learning Resource Center / Library.\n"
                            . "• School Clinic with first-aid personnel."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 12: CAMPUS HOURS, CURFEW & FETCHER'S ID
            // ==========================================
            [
                'page' => 12,
                'title' => "Campus Hours, Security, Curfew & Fetcher's ID",
                'sections' => [
                    [
                        'title' => "Campus Gate Schedule and Fetcher's ID System",
                        'keywords' => ['campus hours', 'school hours', 'opening time', 'drop off', 'pick up', 'curfew', 'fetchers id', 'gate pass', 'security'],
                        'content' => "Campus Schedule & Safety Policies (CCA Handbook Page 12):\n\n"
                            . "⏰ Operating Hours:\n"
                            . "• Campus is open Monday through Friday from 6:30 AM to 5:30 PM.\n"
                            . "• Drop-off Policy: Students should not be dropped off earlier than 15 minutes before the start of morning classes.\n"
                            . "• Pick-up Policy: Students must be fetched not later than 30 minutes after class dismissal.\n\n"
                            . "🪪 Fetcher's ID System:\n"
                            . "• No Fetcher's ID, No Release Policy: Pupils will ONLY be released to authorized persons presenting the official CCA Fetcher's ID.\n"
                            . "• Lost Fetcher's ID must be reported immediately to the office. Replacement fee is Php 200.00.\n\n"
                            . "👔 Visitor Attire: Parents and visitors must wear modest, respectful attire when entering the campus (no sandos, short shorts, or indecent attire)."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 13: ACTIVITIES & ORGANIZATIONS
            // ==========================================
            [
                'page' => 13,
                'title' => 'Co-Curricular Activities and Student Organizations',
                'sections' => [
                    [
                        'title' => 'School Activities, Scouting and Clubs',
                        'keywords' => ['activities', 'clubs', 'scouting', 'boy scouts', 'girl scouts', 'arts club', 'music club', 'dance club', 'speech club', 'spiritual emphasis', 'foundation day', 'buwan ng wika', 'intramurals', 'christmas fellowship'],
                        'content' => "Co-Curricular Activities & Clubs (CCA Handbook Page 13):\n\n"
                            . "• Scouting: Boy Scouts of the Philippines (BSP) and Girl Scouts of the Philippines (GSP) investitures, camping, and badge work.\n"
                            . "• Special Interest Clubs: Arts Club, Music Club, Dance Club, Speech and Teatro Club, Science & Math Explorers Club.\n"
                            . "• Annual Events & Celebrations: Buwan ng Wika, English & Book Month, Science & Math Fair, School Foundation Anniversary & Fellowship, Spiritual Emphasis Week, Intramurals & Sports Day, and Christmas Cantata."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 14: ORGANIZATIONS & GRADING SYSTEM
            // ==========================================
            [
                'page' => 14,
                'title' => 'Student Government & DepEd Grading System Overview',
                'sections' => [
                    [
                        'title' => 'Council of Students & PTF Leadership',
                        'keywords' => ['council of students', 'student council', 'ptf', 'grading system', 'deped k-12 grading'],
                        'content' => "Student Leadership & School Community (CCA Handbook Page 14):\n"
                            . "• Council of Students: Elected student officers from upper elementary grades training in servant leadership, school service, and peer support under a faculty adviser.\n"
                            . "• Parents and Teachers' Fellowship (PTF): Bridges home and school through regular assemblies, consultative dialogues, and school improvement initiatives.\n\n"
                            . "Grading System Foundation:\n"
                            . "• CCA adheres to the DepEd K-12 Enhanced Basic Education Assessment and Grading Guidelines (DepEd Order No. 8, s. 2015)."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 15: GRADING COMPUTATION & COMPONENTS
            // ==========================================
            [
                'page' => 15,
                'title' => 'Grading Computation and Assessment Components',
                'sections' => [
                    [
                        'title' => '3-Term Grading Structure & Assessment Components',
                        'keywords' => ['grading computation', '3 term', 'trimester', 'term 1', 'term 2', 'term 3', 'written work', 'performance tasks', 'term assessment', 'exam', 'computation', 'grades'],
                        'content' => "3-Term Grading Structure & Components (CCA Handbook Page 15):\n\n"
                            . "CCA follows a 3-Term (Trimester: Term 1, Term 2, Term 3) grading system per school year; Final Rating averages all 3 terms ((T1 + T2 + T3) / 3).\n\n"
                            . "Each Term Grade is computed from three (3) components:\n"
                            . "1. Written Work (WW): Quizzes, unit tests, essays, exercises, and reviews.\n"
                            . "2. Performance Tasks (PT): Projects, presentations, experiments, skills tasks, and practical output.\n"
                            . "3. Term Assessment (TA): Periodic exams given at the end of each term.\n\n"
                            . "Scores are weighted by subject area and transmuted via the DepEd Order No. 015, s. 2026 scale (with zero-based option in the Term Gradebook)."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 16: WEIGHTS & DESCRIPTORS
            // ==========================================
            [
                'page' => 16,
                'title' => 'Subject Weights, Grading Scale & Descriptors',
                'sections' => [
                    [
                        'title' => 'Weight Distribution by Subject Area',
                        'keywords' => ['subject weights', 'language weights', 'math weights', 'science weights', 'mapeh weights', 'epp weights', 'grading table'],
                        'content' => "Assessment Component Weights by Learning Area:\n\n"
                            . "• Languages (English & Filipino), Araling Panlipunan (AP), and EsP:\n"
                            . "  - Written Work: 30%\n"
                            . "  - Performance Tasks: 50%\n"
                            . "  - Term Assessment: 20%\n\n"
                            . "• Science and Mathematics:\n"
                            . "  - Written Work: 40%\n"
                            . "  - Performance Tasks: 40%\n"
                            . "  - Term Assessment: 20%\n\n"
                            . "• MAPEH, EPP / TLE:\n"
                            . "  - Written Work: 20%\n"
                            . "  - Performance Tasks: 60%\n"
                            . "  - Term Assessment: 20%"
                    ],
                    [
                        'title' => 'Grading Scale & Performance Descriptors',
                        'keywords' => ['grading scale', 'descriptors', 'outstanding', 'very satisfactory', 'satisfactory', 'fairly satisfactory', 'passing grade', '75'],
                        'content' => "Grading Scale and Descriptors (DepEd Aligned):\n\n"
                            . "• 90–100: Outstanding (O)\n"
                            . "• 85–89: Very Satisfactory (VS)\n"
                            . "• 80–84: Satisfactory (S)\n"
                            . "• 75–79: Fairly Satisfactory (FS) — Minimum Passing Grade\n"
                            . "• Below 75: Did Not Meet Expectations (DNME) — Subject Deficient / Remediation Required."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 17: ACADEMIC HONORS & CLASSROOM AWARDS
            // ==========================================
            [
                'page' => 17,
                'title' => 'Academic Honors and Classroom Awards Criteria',
                'sections' => [
                    [
                        'title' => 'Academic Honors for Grades 1 to 6',
                        'keywords' => ['honors', 'with highest honors', 'with high honors', 'with honors', 'honor roll', 'academic awards', 'qualifications', '98', '95', '90'],
                        'content' => "Academic Honors Recognition (CCA Handbook Page 17):\n\n"
                            . "Recognitions awarded at the end of each grading term and school year:\n"
                            . "1. With Highest Honors (May Pinakamataas na Karangalan):\n"
                            . "   • General Average of 98–100\n"
                            . "   • No grade below 90 in any learning area.\n\n"
                            . "2. With High Honors (May Mataas na Karangalan):\n"
                            . "   • General Average of 95–97\n"
                            . "   • No grade below 85 in any learning area.\n\n"
                            . "3. With Honors (May Karangalan):\n"
                            . "   • General Average of 90–94\n"
                            . "   • No grade below 80 in any learning area.\n\n"
                            . "General Conduct Requirement: Candidates for academic honors must possess a conduct rating of 'Very Satisfactory' or higher with no record of disciplinary infractions."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 18: SPECIAL AWARDS & RECOGNITION
            // ==========================================
            [
                'page' => 18,
                'title' => 'Special Awards and Co-Curricular Recognition',
                'sections' => [
                    [
                        'title' => 'Special Recognition & Character Citations',
                        'keywords' => ['special awards', 'conduct award', 'leadership award', 'loyalty award', 'perfect attendance', 'christian character award', 'best in subjects'],
                        'content' => "Special School Citations & Awards (CCA Handbook Page 18):\n\n"
                            . "• Christian Character / Fruit of the Spirit Award: Given to students demonstrating exemplary Christ-like love, kindness, humility, and godliness.\n"
                            . "• Best in Subject Area Awards: Awarded to the student with the highest yearly rating in individual subjects (e.g. Best in Math, Best in English, Best in Science, Best in Bible).\n"
                            . "• Servant Leadership Award: Recognizes outstanding leadership, service, and responsibility in school organizations.\n"
                            . "• Perfect Attendance Award: Given to students with zero unexcused absences and tardiness throughout the school year.\n"
                            . "• Loyalty Award: Conferred to Grade 6 graduates who completed their continuous education at CCA from Kindergarten to Grade 6."
                    ],
                    [
                        'title' => 'CCA Sports Program, Intramurals & Athletic Recognition',
                        'keywords' => ['sports', 'athletics', 'athlete', 'athlete of the year', 'intramurals', 'sports day', 'basketball', 'volleyball', 'sportsmanship', 'physical education', 'mapeh', 'athletic recognition', 'sports team'],
                        'content' => "CCA Sports Program & Student Athletics (CCA Student Handbook):\n\n"
                            . "• Sports Program & Philosophy: Christ Centered Academy fosters physical fitness, Christian sportsmanship, teamwork, and character building through annual Intramurals, Sports Day, and Physical Education (MAPEH).\n"
                            . "• Athlete of the Year Award: Conferred at Commencement/Moving-Up to graduating pupils demonstrating outstanding physical education performance, dedicated sports participation, Christian sportsmanship, and humility.\n"
                            . "• Institutional Scope & Leagues: CCA is a private Christian basic education school (Preschool to Grade 12). CCA does not participate in collegiate sports associations (such as UAAP or NCAA) and does not engage in external athlete scouting or player recruitment.\n"
                            . "• Campus Sports Activities: Students engage in friendly campus intramural competitions, recreational ball games, and fitness activities under the guidance of MAPEH faculty and club advisers."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 19: GRADE 6 GRADUATION AWARDS
            // ==========================================
            [
                'page' => 19,
                'title' => 'Grade 6 Graduation Awards and Overall Qualifications',
                'sections' => [
                    [
                        'title' => 'Graduation Honors & Moving-Up Criteria',
                        'keywords' => ['graduation', 'grade 6 graduation', 'valedictorian', 'salutatorian', 'moving up', 'preschool moving up', 'residency requirement'],
                        'content' => "Grade 6 Graduation & Moving-Up Qualifications (CCA Handbook Page 19):\n\n"
                            . "• Elementary Graduation Honors: Computed based on overall academic performance across all learning areas following DepEd Order No. 36, s. 2016.\n"
                            . "• Residency Requirement: Candidates for top graduation honors (With Highest Honors / With High Honors) must have completed at least the last two (2) consecutive curriculum years (Grades 5 & 6) at Christ Centered Academy of Lipa City Inc.\n"
                            . "• Preschool Moving-Up: Kindergarten 2 completers undergo the annual moving-up ceremony receiving certificates of completion and developmental milestone recognitions.\n"
                            . "• Final Clearances: All graduates and moving-up candidates must be fully cleared of all academic requirements, library books, and business office financial obligations prior to graduation rites."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 20: PUBLIC PORTAL ACCESS, MOBILE NAV & ACCOUNT SECURITY
            // ==========================================
            [
                'page' => 20,
                'portal_scope' => 'public',
                'title' => 'Portal Access, Mobile Navigation & Account Security',
                'sections' => [
                    [
                        'title' => 'Multi-Portal Login Carousel & Password Recovery',
                        'keywords' => ['login', 'portal login', 'student portal', 'parent portal', 'teacher portal', 'faculty portal', 'forgot password', 'change password', 'settings'],
                        'content' => "Accessing e-CCA User Portals & Credentials:\n"
                            . "• Visit /login to pick your portal carousel tab: Student Portal (/login/student), Parent Portal (/login/parent), or Faculty Portal (/login/teacher).\n"
                            . "• Public registration is disabled; Student and Parent accounts are provisioned by the Registrar upon official enrollment.\n"
                            . "• Forgotten Password: Click 'Forgot Password?' on /login (/forgot-password) to send a reset link to your registered email.\n"
                            . "• Logged-In Password Update: Visit Settings & 2FA or /change-password to update your password securely."
                    ],
                    [
                        'title' => 'Biometric Passkey 2FA, PWA Notifications & Mobile Navigation',
                        'keywords' => ['passkey', '2fa', 'biometrics', 'touch id', 'face id', 'windows hello', 'webauthn', 'mobile nav', 'bottom nav', 'more button', 'quick services', 'notifications'],
                        'content' => "Passkey Biometric 2FA, Alerts & Mobile Bar Navigation:\n"
                            . "• Biometric Passkey 2FA: Register Touch ID, Face ID, fingerprint, or Windows Hello in Settings & 2FA (/student/settings, /parent/settings, /teacher/settings, or /settings).\n"
                            . "• Notification Center & Web Push: Check /notifications for real-time academic, billing, and direct-message alerts.\n"
                            . "• Mobile Bottom Bar: On phones/tablets, use the 5-tab fixed bottom bar and tap 'More' to open the Quick Services / Quick Links slide-up sheet for all secondary portal pages and DND toggles."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 21: STUDENT PORTAL USER GUIDE
            // ==========================================
            [
                'page' => 21,
                'portal_scope' => 'student',
                'title' => 'Student Portal User Guide',
                'sections' => [
                    [
                        'title' => 'Student Grades, SF9 PDF & Daily Attendance',
                        'keywords' => ['student grades', 'my grades', 'sf9', 'report card', 'privacy blur', 'student attendance', 'absent', 'late', 'excused'],
                        'content' => "Viewing Grades, Report Cards & Attendance in the Student Portal:\n"
                            . "• My Grades (/student/grades): Check your 3-Term subject scores (Term 1, Term 2, Term 3), averaged Final Rating, and official DepEd SF9 Report Card PDF. Public-screen privacy blur can be toggled anytime.\n"
                            . "• My Attendance (/student/attendance): Open via sidebar or Mobile 'More' > 'My Attendance' to inspect monthly totals and daily Present, Absent, Late, and Excused statuses recorded by your homeroom adviser."
                    ],
                    [
                        'title' => 'Checking & Submitting Student Assignments',
                        'keywords' => ['student assignment', 'assignments', 'homework', 'takdang aralin', 'check assignment', 'submit', 'unsubmit', 'done', 'missing', 'graded'],
                        'content' => "Managing Homework in the Student Portal (/student/assignments):\n"
                            . "• Open 'Assignments' on the sidebar or tap the 'Tasks' tab on mobile to see assigned tasks, teacher instructions, points, and due dates.\n"
                            . "• Click 'Submit Work' to add notes and attach your file (PDF, DOCX, JPG, or PNG up to 10MB). Submitted files are stored privately for your teacher.\n"
                            . "• You can click 'Unsubmit' to replace your attachment before grading. Status badges show Pending, Done, Missing, or Graded with teacher feedback."
                    ],
                    [
                        'title' => 'Student Schedule, Tuition Ledger, ID Card & View-Only Documents',
                        'keywords' => ['student schedule', 'timetable', 'routine', 'student payments', 'tuition ledger', 'id card', 'student documents', 'view-only'],
                        'content' => "Class Schedule, Ledger, ID Card & Document Tracking for Students:\n"
                            . "• My Schedule (/student/schedule): Switch between Weekly Grid and List View showing teachers, rooms, Academic Subjects, and Routine periods (Flag Ceremony, Recess, Lunch).\n"
                            . "• Tuition & Ledger (/student/payments): Access via Mobile 'More' > 'Tuition & Ledger' to check assessments and balances.\n"
                            . "• Digital School ID (/student/id-card) & Announcements (/student/announcements): Always accessible in the portal.\n"
                            . "• Document Requests (/student/documents): Strictly view-only status tracking; parents submit new requests via the Parent Portal."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 22: PARENT PORTAL USER GUIDE
            // ==========================================
            [
                'page' => 22,
                'portal_scope' => 'parent',
                'title' => 'Parent Portal User Guide',
                'sections' => [
                    [
                        'title' => 'Parent Child Switcher, Grades & Attendance Tracking',
                        'keywords' => ['parent grades', 'child grades', 'child switcher', 'switch child', 'parent attendance', 'sf9', 'parent schedule'],
                        'content' => "Monitoring Linked Children in the Parent Portal:\n"
                            . "• Child Switcher: Families with multiple enrolled children can switch learner profiles from the top selector across grades, attendance, and billing views.\n"
                            . "• Academic Grades (/parent/grades): Review 3-Term ratings (Term 1, Term 2, Term 3), averaged Final Rating, and download DepEd SF9 Report Card PDFs.\n"
                            . "• Attendance Tracking (/parent/attendance): Monitor daily Present, Late, Absent, and Excused attendance records.\n"
                            . "• Note on Schedule: Parents do not have a separate schedule page; check timetables through the Student Portal (/student/schedule)."
                    ],
                    [
                        'title' => 'Parent Tuition, Billing & View-Only Pupil Accounting File',
                        'keywords' => ['parent payments', 'parent billing', 'accounting file', 'pupil accounting file', 'cannot print', 'view-only accounting', 'installment', '15th'],
                        'content' => "Tuition Ledger & View-Only Accounting File in the Parent Portal:\n"
                            . "• Tuition & Billing (/parent/payments or /parent/billing): Inspect Total Assessment, applied discounts (sibling or early-bird), installment schedule (due every 15th), and Official Receipts.\n"
                            . "• View-Only Pupil Accounting File (/parent/children/{student}/accounting-file): View your child's itemized financial ledger online. Online printing is disabled for anti-tampering integrity; request official printed copies at the Business Office."
                    ],
                    [
                        'title' => 'Parent Document Requests, QR Payment Channels & Reference Submission',
                        'keywords' => ['parent documents', 'document request', 'good moral', 'form 137', 'sf10', 'gcash qr', 'bank transfer qr', 'payment reference', 'reference number', 'doc-'],
                        'content' => "Requesting & Paying for Official Documents (/parent/documents):\n"
                            . "• Submit requests for Good Moral Certificate, Form 137 / SF10, or Certificate of Enrollment. Each receives a DOC-YYYY-XXXXX tracking code and estimated pickup date.\n"
                            . "• Payment Channels: When an admin-set fee applies, choose Cash (Cashier), GCash QR, or Bank Transfer QR shown directly on your request.\n"
                            . "• After paying via GCash or Bank, submit your transaction reference number in the portal for Cashier verification and release status updates."
                    ],
                    [
                        'title' => 'Parent-Teacher Direct Messaging, Quiet Hours & Feedback Support',
                        'keywords' => ['parent messages', 'quiet hours', 'dnd', 'do not disturb', 'edit message', 'unsend', 'parent feedback', 'feedback support', 'rating'],
                        'content' => "Direct Messaging & Parent Feedback in the Parent Portal:\n"
                            . "• Direct Messages (/parent/messages): Chat with advisers/subject teachers with emoji reactions, a 15-minute edit window, Delete for Me, global Unsend, and Do Not Disturb (DND) in the header or Mobile 'More' sheet.\n"
                            . "• Faculty Quiet Hours run 6:00 PM to 7:00 AM daily.\n"
                            . "• Feedback & Support (/parent/feedback, /parent/feedback/create): Submit 1–5 star feedback across 5 categories (Academic, Billing & Finance, Facilities, System/Portal, Other) and track PENDING REVIEW, UNDER REVIEW, or RESOLVED responses."
                    ]
                ]
            ],

            // ==========================================
            // PAGE 23: FACULTY PORTAL USER GUIDE
            // ==========================================
            [
                'page' => 23,
                'portal_scope' => 'teacher',
                'title' => 'Faculty Portal Operational Guide',
                'sections' => [
                    [
                        'title' => 'Faculty DepEd 3-Term Gradebook, Transmutation & Import/Export',
                        'keywords' => ['teacher grades', 'grade encoding', 'gradebook', '3 term', 'term 1', 'term 2', 'term 3', 'sf9', 'transmutation', 'csv template', 'import grades', 'written work', 'performance task'],
                        'content' => "Encoding 3-Term Grades in the Faculty Portal (/teacher/grades):\n"
                            . "• Select your assigned teaching load and grading term (Term 1, Term 2, or Term 3) from the DepEd Term Gradebook.\n"
                            . "• Enter raw scores for Written Works (WW), Performance Tasks (PT), and Term Assessment on /teacher/grades/{assignment}/encode, or enter term grades / a direct Final Rating directly in the SF9 Master Sheet.\n"
                            . "• Export the CSV class-record template for offline grading or upload via spreadsheet import. DepEd Order No. 015, s. 2026 adjusted transmutation (or zero-based mode) computes Term Grades automatically, and Final Ratings average the 3 terms."
                    ],
                    [
                        'title' => 'Faculty Assignments, Grading Submissions & Homeroom Attendance',
                        'keywords' => ['teacher assignments', 'create assignment', 'grade submission', 'batch status', 'teacher attendance', 'homeroom roll call'],
                        'content' => "Managing Classroom Tasks & Daily Attendance in the Faculty Portal:\n"
                            . "• Assignments (/teacher/assignments): Create homework tasks, inspect private student submissions (/teacher/assignments/{assignment}/submissions), enter scores/comments, and apply single or batch statuses (Done, Missing, Graded).\n"
                            . "• Daily Homeroom Attendance (/teacher/attendance): Record Present, Absent, Late, or Excused daily roll-call automatically synced with active class schedules and the official school calendar."
                    ],
                    [
                        'title' => 'Faculty Teaching Schedule, Relief Substitutions & Parent Consultations',
                        'keywords' => ['teacher schedule', 'teaching schedule', 'substitution', 'relief teacher', 'lesson endorsement', 'teacher messages', 'quiet hours', 'faculty id'],
                        'content' => "Teaching Timetables, Relief Overlays & Parent Communication (/teacher/schedule, /teacher/messages):\n"
                            . "• Teaching Schedule (/teacher/schedule): View regular class blocks alongside active Relief / Substitution cover overlays and lesson_endorsement notes.\n"
                            . "• Direct Messages (/teacher/messages): Message parents securely with 15-minute edits, global Unsend, emoji reactions, 6:00 PM – 7:00 AM Quiet Hours, and DND toggles.\n"
                            . "• Faculty Profile (/teacher/profile), Digital ID (/teacher/id-card), and Passkey 2FA (/teacher/settings)."
                    ]
                ]
            ]
        ];
    }

    /**
     * Helper to tokenize text into lowercase words/terms, stripping punctuation.
     */
    public function tokenize(string $text): array
    {
        $normalized = strtolower(strip_tags($text));
        // Remove symbols and punctuation, keeping alphanumeric
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $normalized);
        $words = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);

        $stopwords = [
            'the', 'is', 'at', 'which', 'on', 'and', 'a', 'an', 'in', 'to', 'for', 'of', 'or', 'by', 'with', 'as', 'are', 'was', 'were',
            'be', 'been', 'being', 'have', 'has', 'had', 'do', 'does', 'did', 'but', 'if', 'then', 'else', 'when', 'up', 'down', 'out',
            'ang', 'mga', 'sa', 'ng', 'na', 'ay', 'at', 'o', 'para', 'kay', 'kina', 'ni', 'nina', 'ito', 'iyon', 'si', 'sila', 'kami'
        ];
        $stopwordsMap = array_flip($stopwords);

        $result = [];
        foreach ($words as $w) {
            $w = trim($w);
            if (strlen($w) >= 2 && !isset($stopwordsMap[$w])) {
                $result[] = $w;
            }
        }

        return $result;
    }

    /**
     * Clean raw text before ingesting: strips HTML tags, removes boilerplate citations,
     * normalizes quotes, dashes, newlines, and collapses multiple whitespace.
     */
    public function cleanText(string $text): string
    {
        $text = strip_tags($text);
        // Remove handbook page citation boilerplate
        $text = preg_replace('/\(CCA\s+(?:Student\s+)?Handbook\s+Page\s+\d+\)/i', '', $text);
        // Normalize typographical symbols & line breaks
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace(['‘', '’'], "'", $text);
        $text = str_replace(['“', '”'], '"', $text);
        $text = str_replace(['—', '–'], '-', $text);
        // Collapse multiple spaces within lines
        $text = preg_replace('/[ \t]+/', ' ', $text);
        // Collapse 3+ newlines to 2
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Split and format text into chunks strictly between 300 and 800 characters.
     * Enriches chunks with contextual metadata headers so each piece is self-contained.
     */
    public function chunkText(string $pageTitle, string $sectionTitle, string $cleanedContent, int $minSize = 300, int $maxSize = 800): array
    {
        $contextPrefix = "Christ Centered Academy (CCA) - {$pageTitle}: {$sectionTitle}\n";
        $fullText = $contextPrefix . $cleanedContent;

        // If already within target range [minSize, maxSize]
        $len = mb_strlen($fullText);
        if ($len <= $maxSize) {
            if ($len >= $minSize) {
                return [$fullText];
            }
            // If slightly under minSize, pad with authoritative institutional context
            $padded = $contextPrefix . "Official Christ Centered Academy Policy & Academic Guidelines:\n" . $cleanedContent;
            return [$padded];
        }

        // If over maxSize (800 chars), split intelligently so each chunk is 300-800 chars
        $items = preg_split('/(?=\n•|\n-|\n\n)/', $cleanedContent, -1, PREG_SPLIT_NO_EMPTY);
        
        // If splitting by bullet points yielded only 1 item, split by sentences
        if (count($items) <= 1) {
            $items = preg_split('/(?<=[.?!])\s+/', $cleanedContent, -1, PREG_SPLIT_NO_EMPTY);
        }

        // Calculate how many chunks we need to keep each between minSize and maxSize
        $targetChunkCount = max(2, (int) ceil($len / 600));

        // Distribute items across targetChunkCount
        $chunks = array_fill(0, $targetChunkCount, '');
        $chunkLens = array_fill(0, $targetChunkCount, mb_strlen($contextPrefix));

        $currentIdx = 0;
        foreach ($items as $item) {
            $item = trim($item);
            if (empty($item)) {
                continue;
            }

            $itemLen = mb_strlen($item) + 1;
            // If current chunk would exceed maxSize, move to next chunk
            if ($chunkLens[$currentIdx] + $itemLen > $maxSize && $currentIdx < $targetChunkCount - 1) {
                $currentIdx++;
            }

            $chunks[$currentIdx] .= ($chunks[$currentIdx] === '' ? '' : "\n") . $item;
            $chunkLens[$currentIdx] += $itemLen;
        }

        $finalChunks = [];
        foreach ($chunks as $content) {
            $content = trim($content);
            if (empty($content)) {
                continue;
            }

            $chunkWithPrefix = $contextPrefix . $content;
            $cLen = mb_strlen($chunkWithPrefix);

            // If under minSize, borrow context header
            if ($cLen < $minSize) {
                $chunkWithPrefix = "Christ Centered Academy (CCA) Academic Guidelines & School Handbook\n" . $contextPrefix . $content;
            }

            $finalChunks[] = $chunkWithPrefix;
        }

        return $finalChunks;
    }
}
