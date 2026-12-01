<?php

namespace App\Services\Chatbot;

class SystemTutorialRegistry
{
    /**
     * Workflow identification constants (Admin Portal strictly excluded).
     */
    public const WORKFLOW_GRADES         = 'grades';
    public const WORKFLOW_PAYMENTS       = 'payments';
    public const WORKFLOW_ASSIGNMENTS    = 'assignments';
    public const WORKFLOW_ATTENDANCE     = 'attendance';
    public const WORKFLOW_DOCUMENTS      = 'documents';
    public const WORKFLOW_MESSAGES       = 'messages';
    public const WORKFLOW_FEEDBACK       = 'feedback';
    public const WORKFLOW_SCHEDULE       = 'schedule';
    public const WORKFLOW_PASSWORD       = 'password';
    public const WORKFLOW_SECURITY_2FA   = 'security_2fa';
    public const WORKFLOW_MOBILE_NAV     = 'mobile_nav';
    public const WORKFLOW_GRADE_ENCODING = 'grade_encoding';
    public const WORKFLOW_ENROLLMENT     = 'enrollment';

    /**
     * Check if a normalized query represents a general "how to use the system" request.
     */
    public static function isGeneralSystemInquiry(string $norm, string $raw): bool
    {
        $patterns = [
            'how to use the system',
            'how to use system',
            'how do i use the system',
            'how do we use the system',
            'how does this system work',
            'how does the system work',
            'system tutorial',
            'system guide',
            'portal tutorial',
            'portal walkthrough',
            'system walkthrough',
            'help with system',
            'help using the system',
            'guide to using the system',
            'how to navigate the system',
            'how to use website system',
            'how to use cca system',
            'paano gamitin ang system',
            'paano gamitin itong system',
            'paano gamitin ang portal',
            'paano gamitin itong portal',
            'paano gamitin ang website',
            'tutorial paano gamitin',
            'paano gamitin to',
            'turuan mo ako gamitin ang system',
            'paano mag navigate sa system',
            'system user manual',
            'portal user guide',
            'system manual',
        ];

        foreach ($patterns as $pattern) {
            if ($norm === $pattern || str_contains($norm, $pattern)) {
                return true;
            }
        }

        if (preg_match('/\b(how|paano)\b.*\b(use|gamitin)\b.*\b(system|portal|website)\b/i', $norm)) {
            return true;
        }

        if (preg_match('/\b(system|portal)\b.*\b(tutorial|guide|manual|walkthrough)\b/i', $norm)) {
            return true;
        }

        return false;
    }

    /**
     * Match a specific system workflow from the user's normalized inquiry.
     */
    public static function matchWorkflow(string $norm, string $raw, string $role = 'guest'): ?string
    {
        // 1. Faculty Grade Encoding (must be checked before general grade viewing)
        if (
            preg_match('/\b(encode|encoding|input grades|enter grades|mag encode|submit grades|sf9 gradebook|class record|csv template|transmutation)\b/i', $norm) &&
            preg_match('/\b(grade|grades|marka|sf9|class record|written work|performance task)\b/i', $norm)
        ) {
            return self::WORKFLOW_GRADE_ENCODING;
        }

        // 2. Grade Viewing & SF9 Report Card (exclude assignment grading / grade encoding)
        if (
            preg_match('/\b(grade|grades|marka|card|sf9|form 138|report card)\b/i', $norm) &&
            preg_match('/\b(view|check|see|download|tingnan|makita|kunin|access|how to|paano|where|saan)\b/i', $norm) &&
            !preg_match('/\b(encode|input|enter|submit grade|grade encoding|assignment|assignments|homework|submission|submissions)\b/i', $norm)
        ) {
            return self::WORKFLOW_GRADES;
        }

        // 3. Daily Attendance (Student, Parent, Faculty Roll-Call)
        if (
            preg_match('/\b(attendance|absent|late|excused|tardy|roll call|pagliban|pagpasok sa klase)\b/i', $norm) &&
            preg_match('/\b(check|view|see|record|mark|take|log|tingnan|makita|paano|how to|where|saan|how do|how does)\b/i', $norm)
        ) {
            return self::WORKFLOW_ATTENDANCE;
        }

        // 4. Coursework & Assignment Management (Student checking/submitting & Faculty creating/grading)
        if (
            preg_match('/\b(assignment|assignments|homework|coursework|seatwork|gawain|takdang aralin|submission|submissions)\b/i', $norm) &&
            preg_match('/\b(check|view|see|find|submit|upload|pass|turn in|unsubmit|reupload|create|post|grade|score|mark|manage|ipasa|magpasa|gagawa|tingnan|makita|how to|paano|where|saan|how do)\b/i', $norm)
        ) {
            return self::WORKFLOW_ASSIGNMENTS;
        }

        // 5. Tuition Payments, Balances & View-Only Accounting Files
        if (
            preg_match('/\b(tuition|payment|balance|receipt|bayad|babayaran|resibo|soa|billing|installment|accounting file|pupil accounting|statement of account)\b/i', $norm) &&
            preg_match('/\b(how to|paano|pay|magbayad|check|view|upload|send|settle|tingnan|makita|print|download|why|bakit|cannot|cant)\b/i', $norm)
        ) {
            return self::WORKFLOW_PAYMENTS;
        }

        // 6. Official Document Requests & GCash / Bank QR Channels
        if (
            preg_match('/\b(document|documents|document request|good moral|form 137|sf10|cert|certificate of enrollment|diploma|reference number|qr code)\b/i', $norm) &&
            preg_match('/\b(request|order|apply|hingi|humingi|paano|how to|get|track|status|pay|gcash|bank|qr|submit|check|view|student)\b/i', $norm)
        ) {
            return self::WORKFLOW_DOCUMENTS;
        }

        // 7. Parent Feedback & Support Tracking
        if (
            preg_match('/\b(feedback|review|suggestion|support|rating|mungkahi|suhestiyon)\b/i', $norm) &&
            preg_match('/\b(parent|portal|submit|send|give|check|view|track|status|paano|how to|magbigay|magpadala|magpasa|where|saan)\b/i', $norm)
        ) {
            return self::WORKFLOW_FEEDBACK;
        }

        // 8. Teacher Direct Messaging, DND & Quiet Hours
        if (
            (
                preg_match('/\b(message|messages|chat|talk|consult|contact|kausapin|i message|ichat|sulatan|unsend|delete message)\b/i', $norm) &&
                preg_match('/\b(teacher|teachers|adviser|faculty|guro|instructor|parent|parents|magulang|portal|quiet hours|dnd|edit|unsend)\b/i', $norm)
            ) ||
            preg_match('/\b(quiet hours|do not disturb|dnd)\b/i', $norm)
        ) {
            return self::WORKFLOW_MESSAGES;
        }

        // 9. Class Schedule, Teaching Timetable & Relief/Substitution Overlays
        if (
            preg_match('/\b(schedule|timetable|oras ng klase|routine|class hours|relief teacher|substitute schedule|substitution|lesson endorsement)\b/i', $norm) &&
            preg_match('/\b(view|check|see|where|tingnan|makita|paano|how to|work|does|parent|student|teacher|faculty|my)\b/i', $norm)
        ) {
            return self::WORKFLOW_SCHEDULE;
        }

        // 10. Password Management & Account Recovery
        if (
            preg_match('/\b(password|login credentials|palit password|reset password)\b/i', $norm) &&
            preg_match('/\b(change|reset|update|forgot|palitan|magpalit|paano|how to)\b/i', $norm)
        ) {
            return self::WORKFLOW_PASSWORD;
        }

        // 11. Biometric 2FA / Passkeys, ID Cards, Child Switcher & PWA Notifications
        if (
            preg_match('/\b(passkey|passkeys|2fa|two factor|biometric|biometrics|touch id|face id|windows hello|fingerprint|webauthn|id card|digital id|school id|child switcher|switch child|push notification|pwa notification)\b/i', $norm) &&
            preg_match('/\b(setup|set up|enable|register|use|remove|reset|view|check|access|how to|how do|paano|where|saan)\b/i', $norm)
        ) {
            return self::WORKFLOW_SECURITY_2FA;
        }

        // 12. Mobile Bottom Navigation & Quick Services Sheet
        if (
            preg_match('/\b(mobile nav|bottom nav|mobile menu|quick services|quick links|more button|more sheet|phone view|mobile view|mobile navigation)\b/i', $norm)
        ) {
            return self::WORKFLOW_MOBILE_NAV;
        }

        // 13. Online Admissions & Enrollment Application (Public / Applicant)
        if (
            preg_match('/\b(enroll|enrollment|register|registration|admission|admissions|mag enroll|mag register)\b/i', $norm) &&
            preg_match('/\b(how to|paano|steps|procedure|apply|mag apply|online)\b/i', $norm)
        ) {
            return self::WORKFLOW_ENROLLMENT;
        }

        return null;
    }

    /**
     * Generate a role-tailored General System Tutorial Hub.
     * Admin role intentionally receives the public/general guide only.
     */
    public static function generateSystemHub(string $role, string $languageStyle): array
    {
        $isTagalogOrTaglish = in_array($languageStyle, ['tagalog', 'taglish'], true);

        return match ($role) {
            'student' => self::buildStudentHub($isTagalogOrTaglish),
            'parent'  => self::buildParentHub($isTagalogOrTaglish),
            'teacher' => self::buildTeacherHub($isTagalogOrTaglish),
            default   => self::buildGuestHub($isTagalogOrTaglish),
        };
    }

    /**
     * Generate an interactive, step-by-step tutorial card for a specific workflow.
     */
    public static function generateTutorial(string $workflowKey, string $role, string $languageStyle): array
    {
        $isTagalogOrTaglish = in_array($languageStyle, ['tagalog', 'taglish'], true);

        return match ($workflowKey) {
            self::WORKFLOW_GRADES         => self::buildGradesTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_PAYMENTS       => self::buildPaymentsTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_ASSIGNMENTS    => self::buildAssignmentsTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_ATTENDANCE     => self::buildAttendanceTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_DOCUMENTS      => self::buildDocumentsTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_MESSAGES       => self::buildMessagesTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_FEEDBACK       => self::buildFeedbackTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_SCHEDULE       => self::buildScheduleTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_PASSWORD       => self::buildPasswordTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_SECURITY_2FA   => self::buildSecurity2FATutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_MOBILE_NAV     => self::buildMobileNavTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_GRADE_ENCODING => self::buildGradeEncodingTutorial($role, $isTagalogOrTaglish),
            self::WORKFLOW_ENROLLMENT     => self::buildEnrollmentTutorial($role, $isTagalogOrTaglish),
            default                       => self::generateSystemHub($role, $languageStyle),
        };
    }

    /* -------------------------------------------------------------------------
     * ROLE-TAILORED GENERAL SYSTEM HUBS
     * ------------------------------------------------------------------------- */

    protected static function buildStudentHub(bool $isTagalog): array
    {
        if ($isTagalog) {
            $reply = "Magandang araw! Narito ang gabay sa paggamit ng **CCA Student Portal** (desktop sidebar o mobile bottom bar):\n\n"
                . "📘 **Mga Pangunahing Feature ng Student Portal**:\n"
                . "• **My Grades & SF9** (`/student/grades`): Tingnan ang **3-Term grades (Term 1–Term 3)**, Final Rating, remarks, at i-download ang opisyal na DepEd SF9 report card PDF.\n"
                . "• **Assignments & Tasks** (`/student/assignments`): Suriin ang nakatalagang takdang-aralin, mag-upload ng file (PDF/DOCX/image hanggang 10MB), at tingnan ang score at feedback ng guro.\n"
                . "• **My Attendance & Schedule** (`/student/attendance`, `/student/schedule`): Subaybayan ang daily attendance logs at lingguhang timetable.\n"
                . "• **Tuition, Documents & ID Card** (`/student/payments`, `/student/documents`, `/student/id-card`): Tingnan ang tuition ledger, i-track ang document requests (view-only), at buksan ang Digital School ID Card at **Settings & 2FA** (`/student/settings`).\n\n"
                . "Aling feature ang nais mong matutunan ang **Step-by-Step Tutorial**?";
        } else {
            $reply = "Good day! Welcome to the **CCA Student Portal User Guide**. Here is what you can access from the sidebar or mobile bottom bar (`Home`, `Grades`, `Schedule`, `Tasks`, `More`):\n\n"
                . "📘 **Key Student Portal Features**:\n"
                . "• **My Grades & DepEd SF9** (`/student/grades`): Monitor your **3-Term ratings (Term 1–Term 3)**, averaged Final Rating, subject remarks, and download your official SF9 Report Card PDF.\n"
                . "• **Assignments & Tasks** (`/student/assignments`): Check deadlines, instructions, upload coursework, unsubmit before grading, and view teacher feedback.\n"
                . "• **My Attendance & Schedule** (`/student/attendance`, `/student/schedule`): View daily attendance records and your Weekly Grid / List timetable.\n"
                . "• **Tuition, Documents, ID Card & 2FA** (`/student/payments`, `/student/documents`, `/student/id-card`, `/student/settings`): Check your tuition ledger, track document requests (view-only), view your digital ID, and configure Passkey 2FA.\n\n"
                . "Which specific feature would you like a **Step-by-Step Tutorial** for?";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 21, 'title' => 'Student Portal User Guide']],
            'suggestions' => [
                'How to Check Assignments',
                'How to View Grades',
                'How to Check Attendance',
                'How to Set Up Passkey 2FA',
            ],
        ];
    }

    protected static function buildParentHub(bool $isTagalog): array
    {
        if ($isTagalog) {
            $reply = "Magandang araw po! Narito ang opisyal na gabay sa paggamit ng **CCA Parent Portal**:\n\n"
                . "👨‍👩‍👧 **Mga Pangunahing Module ng Parent Portal**:\n"
                . "• **Child Switcher, Grades & Attendance** (`/parent/grades`, `/parent/attendance`): Lumipat sa profile ng bawat anak, tingnan ang **3-Term grades (Term 1–Term 3)**, Final Rating/SF9 PDF, at daily attendance.\n"
                . "• **Tuition & View-Only Accounting File** (`/parent/payments`, `/parent/billing`): Suriin ang installment schedule (tuwing ika-15 ng buwan), OR records, at View-Only Pupil Accounting File.\n"
                . "• **Document Requests & QR Payment** (`/parent/documents`): Mag-request ng Good Moral, Form 137/SF10, o Certificate of Enrollment; tingnan ang GCash/Bank QR at isumite ang reference number.\n"
                . "• **Direct Messages, Feedback & 2FA** (`/parent/messages`, `/parent/feedback`, `/parent/settings`): Mag-chat sa guro (may DND at Quiet Hours 6PM–7AM), magpasa ng feedback, at mag-setup ng Passkey 2FA.\n\n"
                . "Aling gabay po ang nais ninyong buksan?";
        } else {
            $reply = "Good day! Welcome to the **CCA Parent Portal User Guide**. Everything is available from your sidebar or mobile bottom bar (`Home`, `Grades`, `Tuition`, `Messages`, `More`):\n\n"
                . "👨‍👩‍👧 **Key Parent Portal Modules**:\n"
                . "• **Grades, Attendance & Child Switcher** (`/parent/grades`, `/parent/attendance`): Switch between linked children, inspect **3-Term grades (Term 1–Term 3)**, Final Rating/SF9 PDFs, and check daily attendance logs.\n"
                . "• **Tuition, Billing & View-Only Accounting File** (`/parent/payments`, `/parent/billing`): Track monthly installments (due every 15th), Official Receipts, and the View-Only Pupil Accounting File.\n"
                . "• **Document Requests & QR Channels** (`/parent/documents`): Request Good Moral, Form 137/SF10, or Enrollment Certificates; view Cash/GCash/Bank QR details and submit payment reference numbers.\n"
                . "• **Messages, Feedback & Security** (`/parent/messages`, `/parent/feedback`, `/parent/settings`): Message teachers (6:00 PM – 7:00 AM Quiet Hours & DND), submit school feedback, and manage Passkey 2FA.\n\n"
                . "Which module would you like a **Step-by-Step Tutorial** for?";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 22, 'title' => 'Parent Portal User Guide']],
            'suggestions' => [
                'How to View Child Grades',
                'How to Pay Document Request',
                'How to Submit Parent Feedback',
                'How to Message Teacher',
            ],
        ];
    }

    protected static function buildTeacherHub(bool $isTagalog): array
    {
        if ($isTagalog) {
            $reply = "Magandang araw, Guro! Narito ang gabay sa paggamit ng **CCA Faculty Portal**:\n\n"
                . "👩‍🏫 **Mga Module sa Faculty Portal**:\n"
                . "• **Grade Encoding & SF9** (`/teacher/grades`): Piliin ang teaching load, i-encode ang WW, PT, at QA scores (o mag-import/export gamit ang CSV template) na may automatic DepEd transmutation.\n"
                . "• **Assignments & Grading** (`/teacher/assignments`): Gumawa ng takdang-aralin, suriin ang pribadong student submissions, magbigay ng score/feedback, at mag-batch status update.\n"
                . "• **Daily Attendance & Schedule** (`/teacher/attendance`, `/teacher/schedule`): I-record ang homeroom attendance roll-call at tingnan ang teaching timetable kasama ang Relief/Substitution overlays.\n"
                . "• **Parent Messages, ID Card & 2FA** (`/teacher/messages`, `/teacher/id-card`, `/teacher/settings`): Makipag-ugnayan sa magulang gamit ang Quiet Hours (6PM–7AM) at DND toggle, at i-setup ang Passkey 2FA.\n\n"
                . "Aling faculty workflow ang nais ninyong tingnan?";
        } else {
            $reply = "Good day, Esteemed Faculty! Welcome to the **CCA Faculty Portal Operational Guide** (sidebar & mobile bar: `Home`, `Grades`, `Classes`, `Messages`, `More`):\n\n"
                . "👩‍🏫 **Key Faculty Portal Modules**:\n"
                . "• **DepEd SF9 Term Gradebook** (`/teacher/grades`): Encode Written Works, Performance Tasks, and Term Assessments across **Term 1, Term 2, and Term 3** with automatic DepEd transmutation plus CSV template export/import.\n"
                . "• **Coursework & Submissions** (`/teacher/assignments`): Create assignments, review private learner submissions, score work, and batch-update statuses.\n"
                . "• **Attendance & Teaching Schedule** (`/teacher/attendance`, `/teacher/schedule`): Record daily homeroom roll-call and view your teaching timetable including Relief/Substitution overlays and `lesson_endorsement` notes.\n"
                . "• **Parent Messaging, ID & Security** (`/teacher/messages`, `/teacher/id-card`, `/teacher/settings`): Message parents with 6:00 PM – 7:00 AM Quiet Hours and DND support, view your Faculty ID Card, and configure Passkey 2FA.\n\n"
                . "Which instructional workflow would you like a **Step-by-Step Tutorial** for?";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 23, 'title' => 'Faculty Portal Operational Guide']],
            'suggestions' => [
                'How Teachers Encode Grades',
                'How to Create and Grade Assignments',
                'Homeroom Attendance Guide',
                'Teacher Schedule & Substitution',
            ],
        ];
    }

    protected static function buildGuestHub(bool $isTagalog): array
    {
        if ($isTagalog) {
            $reply = "Magandang araw! Narito ang opisyal na gabay sa **Christ Centered Academy (e-CCA) Online System**:\n\n"
                . "🌐 **Paano Gamitin ang e-CCA Website at Portals**:\n"
                . "1. **Online Admissions & Enrollment** (`/admissions`):\n"
                . "   Mag-apply online para sa Kindergarten (K1/K2) o Elementary (Grades 1–6) sa pamamagitan ng 5-step admissions flow.\n"
                . "2. **Mga Portal ng Gumagamit** (`/login`):\n"
                . "   - 🎓 **Student Portal**: Para tingnan ang grades, assignments, attendance, schedule, at tuition ledger.\n"
                . "   - 👨‍👩‍👧 **Parent Portal**: Para subaybayan ang grades at attendance ng anak, tingnan ang tuition/accounting file, mag-request ng dokumento, magpasa ng feedback, at mag-chat sa guro.\n"
                . "   - 👩‍🏫 **Teacher Portal**: Para sa grade encoding, assignments, homeroom attendance, teaching schedules, at konsultasyon sa magulang.\n"
                . "3. **Mobile Navigation & Seguridad**:\n"
                . "   Gamitin ang 5-tab mobile bottom bar (`More` ➔ `Quick Services` / `Quick Links`) at Passkey Biometric 2FA sa Settings.\n\n"
                . "Aling proseso ang nais ninyong malaman nang hakbang-hakbang?";
        } else {
            $reply = "Good day! Welcome to the **Christ Centered Academy (e-CCA) Online System Guide**:\n\n"
                . "🌐 **How the System Works Across Public & Authorized Portals**:\n"
                . "1. **Online Admissions & Tuition Info** (`/admissions`):\n"
                . "   Complete admissions in 5 clear steps and review Full Cash, Monthly Installment (every 15th), and sibling discounts.\n"
                . "2. **Authorized User Portals** (`/login`):\n"
                . "   - 🎓 **Student Portal** (`/login/student`): View **3-Term (Term 1–Term 3)** grades & SF9 PDFs, check/submit assignments, track attendance, check weekly schedules, and view tuition.\n"
                . "   - 👨‍👩‍👧 **Parent Portal** (`/login/parent`): Switch between linked children, check grades & attendance, inspect tuition & View-Only Accounting Files, request documents (Cash/GCash/Bank QR), submit feedback, and message teachers.\n"
                . "   - 👩‍🏫 **Teacher Portal** (`/login/teacher`): Encode DepEd SF9 grades, create & grade assignments, take homeroom attendance, view schedules/substitutions, and message parents.\n"
                . "3. **Mobile Navigation & Security**:\n"
                . "   Navigate on mobile via the bottom bar (`More` ➔ `Quick Services`) and protect accounts with Touch ID / Face ID / Windows Hello Passkey 2FA.\n\n"
                . "Which workflow would you like a **Step-by-Step Tutorial** for?";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 20, 'title' => 'Portal Access & System Overview']],
            'suggestions' => [
                'How to View Grades',
                'How to Check Assignments',
                'How to Check Attendance',
                'How to Enroll Online',
            ],
        ];
    }

    /* -------------------------------------------------------------------------
     * STEP-BY-STEP SPECIFIC WORKFLOW TUTORIALS
     * ------------------------------------------------------------------------- */

    protected static function buildGradesTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = ($role === 'parent') ? '/parent/grades' : '/student/grades';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Tingnan ang 3-Term Grades at I-download ang SF9 Report Card**\n\n"
                . "🎯 **Layunin**: Makita ang grades sa **3 Terms (Term 1, Term 2, Term 3)** sa bawat asignatura, ang averaged Final Rating, general average, at makuha ang opisyal na DepEd SF9 PDF.\n"
                . "🔑 **Kailangan**: Naka-login sa **Student Portal** (`/student/grades`) o **Parent Portal** (`/parent/grades`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Grades Module**:\n"
                . "   Sa desktop sidebar i-click ang **'My Grades'** / **'Academic Grades'**, o sa mobile bottom bar i-tap ang **'Grades'** tab (`{$targetRoute}`).\n"
                . ($role === 'parent' ? "2. **Piliin ang Anak (Child Switcher)**:\n   Kung mahigit sa isa ang naka-enroll na anak, gamitin ang **Child Switcher** dropdown sa itaas upang pumili ng learner.\n" : "2. **Suriin ang Profile Summary**:\n   Tingnan ang active School Year, Grade & Section, at Class Adviser sa itaas ng page (may privacy blur indicator kung naka-activate para sa proteksyon sa screen).\n")
                . "3. **Suriin ang 3-Term Scores (Term 1–Term 3) at Final Rating**:\n"
                . "   Tingnan sa SF9 Report Card table ang mga column para sa **Term 1**, **Term 2**, at **Term 3**, kasama ang averaged **Final Rating** (`(T1 + T2 + T3) / 3`) at remarks.\n"
                . "4. **I-download o I-print ang Opisyal na SF9 Report Card**:\n"
                . "   I-click ang **'Download SF9 Report Card'** upang makakuha ng printable copy.\n\n"
                . "💡 **Paalala**: Ang CCA ay gumagamit ng **3-Term grading structure (Term 1, Term 2, Term 3)** (DepEd Order No. 015, s. 2026 transmutation) at **75** ang minimum passing grade. Kung blangko o 'Pending' pa ang term column, kasalukuyan pa itong tinatapos i-encode ng guro.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Grades & SF9]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to View 3-Term Grades & Download Your DepEd SF9 Report Card**\n\n"
                . "🎯 **Objective**: Check subject grades across **3 Terms (Term 1, Term 2, Term 3)**, averaged **Final Rating**, General Average, and get your official printable DepEd SF9 Report Card.\n"
                . "🔑 **Prerequisites**: Signed in to the **Student Portal** (`/student/grades`) or **Parent Portal** (`/parent/grades`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open the Grades Page**:\n"
                . "   Click **'My Grades'** / **'Academic Grades'** in the desktop sidebar, or tap the **'Grades'** tab on the mobile bottom bar (`{$targetRoute}`).\n"
                . ($role === 'parent' ? "2. **Select Your Child (Child Switcher)**:\n   If you have multiple enrolled children, choose the learner from the **Child Switcher** selector at the top of the screen.\n" : "2. **Review Your Academic Profile**:\n   Verify your active School Year, Grade Level/Section, and Class Adviser (remember your privacy screen blur reminder in public places).\n")
                . "3. **Review 3-Term Grades (Term 1–Term 3) & Final Rating**:\n"
                . "   Inspect each subject's columns for **Term 1**, **Term 2**, and **Term 3**, plus the automatically averaged **Final Rating** (`(T1 + T2 + T3) / 3`) and Passed/Pending remarks.\n"
                . "4. **Print or Download DepEd SF9 Report Card**:\n"
                . "   Click **'Download SF9 Report Card'** in the toolbar to generate your official printable copy.\n\n"
                . "💡 **Note**: CCA uses a **3-Term grading system** (**Term 1, Term 2, Term 3**) with DepEd Order No. 015, s. 2026 transmutation; minimum passing rating is **75**. Blank or Pending term entries are still being finalized by your subject teacher.\n\n"
                . "👉 **Quick Action**: [Open Grades & SF9 Console]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Student Handbook', 'page' => 15, 'title' => 'Grading System & DepEd SF9 Guidelines']],
            'suggestions' => [
                'How to Check Assignments',
                'How to Check Attendance',
                'How to Pay Tuition Online',
                'Portal Login Guide',
            ],
        ];
    }

    protected static function buildPaymentsTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = ($role === 'student') ? '/student/payments' : '/parent/payments';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Tingnan ang Tuition Ledger, Installments at Accounting File**\n\n"
                . "🎯 **Layunin**: Suriin ang tuition assessment, sibling/early-bird discounts, monthly due dates, Official Receipts, at View-Only Pupil Accounting File.\n"
                . "🔑 **Kailangan**: Naka-login sa **Parent Portal** (`/parent/payments` o `/parent/billing`) o **Student Portal** (`/student/payments`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Tuition & Billing**:\n"
                . "   Sa Parent Portal i-tap ang **'Tuition'** tab sa mobile bar o **'Tuition & Billing'** sa sidebar. Sa Student Portal, buksan ang **'More' ➔ 'Tuition & Ledger'** (`{$targetRoute}`).\n"
                . "2. **Suriin ang Statement & Discounts**:\n"
                . "   Makikita ang kabuuang tuition, Other School Fees (OSF), mga aprubadong sibling o early-enrollee discounts, at natitirang balanse.\n"
                . "3. **Tingnan ang Monthly Installment Schedule**:\n"
                . "   Ang buwanang hulog ay nakatakda **tuwing ika-15 ng bawat buwan** (Agosto 15 hanggang Mayo 15). Makikita rin dito ang listahan ng na-issue na Official Receipts (OR).\n"
                . "4. **Parent View-Only Pupil Accounting File**:\n"
                . "   Sa Parent Portal, maaaring buksan ang View-Only Pupil Accounting File ng bawat anak upang tingnan ang itemized ledger. **Naka-disable ang pag-print online** upang mapanatiling opisyal at tamper-free ang dokumento; humingi ng printed official copy sa **Business Office / Cashier**.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Tuition & Ledger]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to Check Tuition Balances, Installments & View-Only Accounting Files**\n\n"
                . "🎯 **Objective**: Inspect your tuition assessment, applied discounts, 15th-of-the-month installment plan, Official Receipts, and the View-Only Pupil Accounting File.\n"
                . "🔑 **Prerequisites**: Logged in to the **Parent Portal** (`/parent/payments`, `/parent/billing`) or **Student Portal** (`/student/payments`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open Tuition & Billing**:\n"
                . "   - **Parents**: Click **'Tuition & Billing'** in the sidebar or tap **'Tuition'** in the mobile bottom bar (`/parent/payments`).\n"
                . "   - **Students**: Tap **'More' ➔ 'Tuition & Ledger'** (`/student/payments`).\n"
                . "2. **Review Financial Summary & Discounts**:\n"
                . "   Check Total Tuition, Other School Fees (OSF), sibling/early discounts, total paid, and remaining balance.\n"
                . "3. **Track Installment Due Dates & Receipts**:\n"
                . "   Monthly installments fall due on the **15th of each month** (August 15 – May 15). Settled payments display their Official Receipt (OR) numbers and dates.\n"
                . "4. **View-Only Pupil Accounting File (Parents Only)**:\n"
                . "   Open a child's Accounting File directly from the billing view to inspect the itemized ledger. **Printing is intentionally disabled** on the portal to prevent tampering—request stamped official hard copies directly from the **CCA Business Office / Cashier**.\n\n"
                . "👉 **Quick Action**: [Open Tuition & Ledger]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Student Handbook', 'page' => 10, 'title' => 'Financial Regulations & Installment Terms']],
            'suggestions' => [
                'How to Pay Document Request',
                'Full Cash Payment Plan',
                'Sibling Discounts (20%-30%)',
                'How to View Grades',
            ],
        ];
    }

    protected static function buildAssignmentsTutorial(string $role, bool $isTagalog): array
    {
        if ($role === 'teacher') {
            $targetRoute = '/teacher/assignments';
            if ($isTagalog) {
                $reply = "📘 **TUTORIAL (FACULTY): Paano Gumawa at Mag-grade ng Assignments**\n\n"
                    . "🎯 **Layunin**: Mag-post ng homework/tasks para sa klase, suriin ang pribadong submissions ng estudyante, at magbigay ng score o feedback.\n"
                    . "🔑 **Kailangan**: Faculty Portal account (`{$targetRoute}`).\n\n"
                    . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                    . "1. **Buksan ang Assignments Module**:\n   I-click ang **'Assignments'** sa sidebar o **'Classes'** sa mobile bottom bar (`{$targetRoute}`).\n"
                    . "2. **Gumawa ng Assignment**:\n   I-click ang Create/New Assignment, piliin ang subject load at section, ilagay ang title, instructions, max score, at due date.\n"
                    . "3. **Suriin ang Pribadong Submissions**:\n   Buksan ang **Submissions** ng gawain upang makita at ma-download nang ligtas ang files ng bawat mag-aaral.\n"
                    . "4. **Mag-grade at Mag-update ng Status**:\n   Maglagay ng score at teacher feedback, o gumamit ng batch status update (`Done`, `Missing`, `Graded`).\n\n"
                    . "👉 **Mabilisang Aksyon**: [Buksan ang Faculty Assignments]({$targetRoute})";
            } else {
                $reply = "📘 **TUTORIAL (FACULTY): How to Create Assignments & Grade Student Submissions**\n\n"
                    . "🎯 **Objective**: Publish classroom tasks, inspect private learner file uploads, assign scores/feedback, and manage completion statuses.\n"
                    . "🔑 **Prerequisites**: Faculty Portal login (`{$targetRoute}`).\n\n"
                    . "🪜 **Step-by-Step Instructions**:\n"
                    . "1. **Open Assignments**:\n   Click **'Assignments'** on the desktop sidebar or tap **'Classes'** on the mobile bottom bar (`{$targetRoute}`).\n"
                    . "2. **Create a Task**:\n   Select your assigned class/subject, enter clear instructions, due date, points/rubric, and save to publish immediately to students.\n"
                    . "3. **Inspect Submissions**:\n   Open the assignment's **Submissions** view to securely preview or download each student's attached homework.\n"
                    . "4. **Score & Return Feedback**:\n   Record numeric scores and comments, or apply single/batch status updates (`Done`, `Missing`, `Graded`).\n\n"
                    . "👉 **Quick Action**: [Open Faculty Assignments]({$targetRoute})";
            }

            return [
                'reply' => $reply,
                'offerHandoff' => false,
                'sources' => [['document' => 'CCA Website & SIS', 'page' => 23, 'title' => 'Faculty Coursework & Grading Guide']],
                'suggestions' => [
                    'How Teachers Encode Grades',
                    'Homeroom Attendance Guide',
                    'Teacher Schedule & Substitution',
                    'How to Message Parents',
                ],
            ];
        }

        $targetRoute = '/student/assignments';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Tingnan at Ipasa ang Assignments Online**\n\n"
                . "🎯 **Layunin**: Makita ang lahat ng pending at natapos na takdang-aralin, mag-upload ng sagot, at suriin ang marka o puna ng guro.\n"
                . "🔑 **Kailangan**: Naka-login sa **Student Portal** (`{$targetRoute}`) at handa ang file (PDF, DOCX, JPG, o PNG hanggang 10MB).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Assignments Console**:\n"
                . "   I-click ang **'Assignments'** sa desktop sidebar o i-tap ang **'Tasks'** tab sa mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Tingnan ang Detalye at Status**:\n"
                . "   Suriin ang asignatura, panuto ng guro, due date, at status badge (`Pending`, `Done`, `Missing`, o `Graded`).\n"
                . "3. **Mag-attach at Mag-submit ng File**:\n"
                . "   Buksan ang submission box, magdagdag ng notes kung nais, i-click ang **'Choose File'** upang ilakip ang iyong gawa, at i-click ang **Submit**.\n"
                . "4. **Pagbabago bago I-grade (Unsubmit)**:\n"
                . "   Kung hindi pa namamarkahan ng guro, maaari kang mag-**Unsubmit** upang palitan ang file. Kapag na-grade na, makikita ang iyong score at teacher feedback.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Student Assignments]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to Check & Submit Assignments Online**\n\n"
                . "🎯 **Objective**: Check pending tasks, review teacher instructions and due dates, upload coursework, and read scores/feedback.\n"
                . "🔑 **Prerequisites**: Signed in to the **Student Portal** (`{$targetRoute}`); file attachments support PDF, DOCX, JPG, or PNG up to 10MB.\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open the Assignments Page**:\n"
                . "   Click **'Assignments'** in the desktop sidebar or tap the **'Tasks'** tab on the mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Review Task List & Statuses**:\n"
                . "   Check subject name, teacher instructions, deadlines, and current status badges (`Pending`, `Done`, `Missing`, `Graded`).\n"
                . "3. **Upload & Submit Coursework**:\n"
                . "   Click **'Submit Work'**, optionally add student notes, attach your completed file via **'Choose File'**, and click **Submit**.\n"
                . "4. **Edit via Unsubmit & View Feedback**:\n"
                . "   Before a teacher grades your work, you may click **Unsubmit** to replace your file. Once graded, your score and teacher remarks appear on the task card.\n\n"
                . "👉 **Quick Action**: [Open Student Assignments]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 21, 'title' => 'Student Coursework & Digital Submissions']],
            'suggestions' => [
                'How to View Grades',
                'How to Check Attendance',
                'How to Check Schedule',
                'How to Set Up Passkey 2FA',
            ],
        ];
    }

    protected static function buildAttendanceTutorial(string $role, bool $isTagalog): array
    {
        if ($role === 'teacher') {
            $targetRoute = '/teacher/attendance';
            if ($isTagalog) {
                $reply = "📘 **TUTORIAL (FACULTY): Paano Mag-record ng Daily Homeroom Attendance**\n\n"
                    . "🎯 **Layunin**: Itala ang pang-araw-araw na attendance ng iyong advisory section (Present, Absent, Late, Excused).\n"
                    . "🔑 **Kailangan**: Faculty Portal account (`{$targetRoute}`).\n\n"
                    . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                    . "1. **Buksan ang Daily Attendance**:\n   I-click ang **'Daily Attendance'** sa sidebar o **'More' ➔ 'Daily Attendance'** sa mobile (`{$targetRoute}`).\n"
                    . "2. **Piliin ang Petsa at Section**:\n   Naka-sync ang dates sa official school calendar at class schedules (walang roll-call sa holidays o walang pasok).\n"
                    . "3. **Markahan at I-save**:\n   Itakda ang bawat mag-aaral bilang **Present**, **Absent**, **Late**, o **Excused** at i-click ang **Save Attendance**.\n\n"
                    . "👉 **Mabilisang Aksyon**: [Buksan ang Faculty Attendance]({$targetRoute})";
            } else {
                $reply = "📘 **TUTORIAL (FACULTY): How to Record Daily Homeroom Attendance**\n\n"
                    . "🎯 **Objective**: Log daily homeroom roll-call (`Present`, `Absent`, `Late`, `Excused`) synced with the school calendar and timetables.\n"
                    . "🔑 **Prerequisites**: Faculty Portal account with advisory/class load (`{$targetRoute}`).\n\n"
                    . "🪜 **Step-by-Step Instructions**:\n"
                    . "1. **Open Daily Attendance**:\n   Click **'Daily Attendance'** in the desktop sidebar or tap **'More' ➔ 'Daily Attendance'** on mobile (`{$targetRoute}`).\n"
                    . "2. **Select Date & Section**:\n   Attendance dates automatically respect configured school days, events, and class schedules.\n"
                    . "3. **Mark & Save Roll-Call**:\n   Select **Present**, **Absent**, **Late**, or **Excused** for each pupil, add notes if needed, and click **Save**.\n\n"
                    . "👉 **Quick Action**: [Open Daily Attendance]({$targetRoute})";
            }

            return [
                'reply' => $reply,
                'offerHandoff' => false,
                'sources' => [['document' => 'CCA Website & SIS', 'page' => 23, 'title' => 'Faculty Homeroom Attendance Guide']],
                'suggestions' => [
                    'How Teachers Encode Grades',
                    'Teacher Schedule & Substitution',
                    'How to Create Assignments',
                    'How to Message Parents',
                ],
            ];
        }

        $targetRoute = ($role === 'parent') ? '/parent/attendance' : '/student/attendance';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Tingnan ang Daily Attendance Logs**\n\n"
                . "🎯 **Layunin**: Masubaybayan ang attendance record (`Present`, `Absent`, `Late`, `Excused`) at buwanang buod ng pagpasok.\n"
                . "🔑 **Kailangan**: Student Portal (`/student/attendance`) o Parent Portal (`/parent/attendance`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Pumunta sa Attendance Page**:\n"
                . "   Sa desktop sidebar i-click ang **'My Attendance'** / **'Attendance Tracking'**, o sa mobile i-tap ang **'More' ➔ 'Attendance'** (`{$targetRoute}`).\n"
                . ($role === 'parent' ? "2. **Piliin ang Anak (Kung Higit sa Isa)**:\n   Gamitin ang **Child Switcher** sa itaas upang tingnan ang attendance ng napiling anak.\n" : "2. **Suriin ang Monthly Summary Cards**:\n   Tingnan ang bilang ng Present, Absent, Late, at Excused sa napiling buwan o term.\n")
                . "3. **Tingnan ang Daily Calendar / Log**:\n"
                . "   Suriin ang bawat petsa para sa eksaktong status at tala ng guro.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Attendance Console]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to Check Attendance Logs**\n\n"
                . "🎯 **Objective**: View daily attendance statuses (`Present`, `Absent`, `Late`, `Excused`) and monthly attendance summaries.\n"
                . "🔑 **Prerequisites**: Signed in to the **Student Portal** (`/student/attendance`) or **Parent Portal** (`/parent/attendance`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Navigate to Attendance**:\n"
                . "   Click **'My Attendance'** / **'Attendance Tracking'** in the sidebar, or tap **'More' ➔ 'Attendance'** on mobile (`{$targetRoute}`).\n"
                . ($role === 'parent' ? "2. **Select Child Profile**:\n   Use the top **Child Switcher** if you monitor multiple enrolled children.\n" : "2. **Review Attendance Summary**:\n   Inspect total counts for **Present**, **Absent**, **Late**, and **Excused** days.\n")
                . "3. **Inspect Daily Entries**:\n"
                . "   Scroll through the date log or calendar filter to verify specific dates recorded by your adviser.\n\n"
                . "👉 **Quick Action**: [Open Attendance Console]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 21, 'title' => 'Student & Parent Attendance Tracking']],
            'suggestions' => [
                'How to View Grades',
                'How to Check Schedule',
                'How to Check Assignments',
                'Mobile Navigation Guide',
            ],
        ];
    }

    protected static function buildDocumentsTutorial(string $role, bool $isTagalog): array
    {
        if ($role === 'student') {
            if ($isTagalog) {
                $reply = "📘 **TUTORIAL (STUDENT): Paano Tingnan ang Document Request Status**\n\n"
                    . "🎯 **Paalala**: Ang **Student Portal** (`/student/documents`) ay **view-only** para sa tracking ng status; ang mga **magulang lamang** (`/parent/documents`) ang maaaring mag-submit ng bagong document request at magpasa ng bayad.\n\n"
                    . "🪜 **Mga Hakbang**:\n"
                    . "1. I-click ang **'Document Requests'** sa sidebar o **'More' ➔ 'Document Requests'** (`/student/documents`).\n"
                    . "2. Makikita ang Reference ID (`DOC-YYYY-XXXXX`), status, at estimated pickup date.\n"
                    . "3. Para humiling ng bagong Good Moral, Form 137/SF10, o Certificate of Enrollment, hilingin sa iyong magulang na gamitin ang **Parent Portal**.\n\n"
                    . "👉 **Mabilisang Aksyon**: [Buksan ang Document Tracking](student/documents)";
                $reply = str_replace('(student/documents)', '(/student/documents)', $reply);
            } else {
                $reply = "📘 **TUTORIAL (STUDENT): Viewing Document Request Status (View-Only)**\n\n"
                    . "🎯 **Important Note**: On the **Student Portal** (`/student/documents`), document requests are **view-only**. Only authorized **Parents/Guardians** via `/parent/documents` can submit new official document requests and upload remittance references.\n\n"
                    . "🪜 **Steps to Track Status**:\n"
                    . "1. Click **'Document Requests'** in your sidebar or tap **'More' ➔ 'Document Requests'** (`/student/documents`).\n"
                    . "2. Review each request's tracking ID (`DOC-YYYY-XXXXX`), status (`Pending` ➔ `Processing` ➔ `Ready for Pickup`), and estimated release date.\n\n"
                    . "👉 **Quick Action**: [Open Student Document Tracker](/student/documents)";
            }

            return [
                'reply' => $reply,
                'offerHandoff' => false,
                'sources' => [['document' => 'CCA Website & SIS', 'page' => 21, 'title' => 'Student View-Only Document Tracking']],
                'suggestions' => [
                    'How to View Grades',
                    'How to Check Assignments',
                    'Tuition & Ledger Guide',
                    'How to Set Up Passkey 2FA',
                ],
            ];
        }

        $targetRoute = '/parent/documents';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL (PARENT): Paano Mag-request at Magbayad ng School Documents Online**\n\n"
                . "🎯 **Layunin**: Mag-request ng Good Moral Certificate, Form 137 / SF10, o Certificate of Enrollment at magsumite ng bayad via Cash, GCash QR, o Bank Transfer QR.\n"
                . "🔑 **Kailangan**: Naka-login sa **Parent Portal** (`{$targetRoute}`). *(Paalala: View-only lamang ang Student Portal; dito sa Parent Portal nagpapasa ng request.)*\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Document Requests**:\n   I-click ang **'Document Requests'** sa sidebar o **'More' ➔ 'Document Requests'** (`{$targetRoute}`).\n"
                . "2. **Magpasa ng Request**:\n   Piliin ang anak, uri ng dokumento, at layunin, at makakatanggap ng tracking ID (`DOC-YYYY-XXXXX`) at estimated pickup date.\n"
                . "3. **Bayaran Gamit ang Assigned QR / Cashier Channels**:\n   Kapag may nakatakdang fee sa dokumento, makikita ang **Cash (Cashier Desk)**, **GCash QR Code**, o **Bank Transfer QR Code** at account details direktang naka-display sa request card.\n"
                . "4. **Isumite ang Reference Number**:\n   Pagkatapos magpadala via GCash o Bank Transfer, ilagay ang **Transaction Reference Number** sa payment reference form.\n"
                . "5. **Cashier Verification & Pickup**:\n   Ibeberipika ng Cashier ang reference at iu-update ang status hanggang `Ready for Pickup` sa Registrar's Office.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Document Requests]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL (PARENT): How to Request & Pay for Official School Documents**\n\n"
                . "🎯 **Objective**: Request Good Moral Certificates, Form 137 (SF10), or Certificates of Enrollment, track `DOC-YYYY-XXXXX` requests, and pay via Cash or GCash/Bank QR channels.\n"
                . "🔑 **Prerequisites**: Verified **Parent Portal** account (`{$targetRoute}`). *(Students can only track existing requests in view-only mode; parents submit requests.)*\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open Document Requests**:\n   Click **'Document Requests'** in the sidebar or tap **'More' ➔ 'Document Requests'** (`{$targetRoute}`).\n"
                . "2. **Submit Requisition**:\n   Select the child, document type, and purpose, then submit to receive a `DOC-YYYY-XXXXX` tracking number and estimated pickup date.\n"
                . "3. **Review Payment Channels & QR Codes**:\n   When an admin-configured document fee applies, available payment options appear (**Cash** at Cashier, **GCash** with QR image, or **Bank Transfer** with QR/account details).\n"
                . "4. **Submit Payment Reference Number**:\n   After transferring via GCash or Bank, enter your **Payment Reference Number** on the request card for Finance/Cashier verification.\n"
                . "5. **Track Release**:\n   Monitor live status updates until `Ready for Pickup` at the Registrar's Office.\n\n"
                . "👉 **Quick Action**: [Open Document Requests]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Student Handbook', 'page' => 22, 'title' => 'Document Requests & QR Payment Channels']],
            'suggestions' => [
                'How to View Child Grades',
                'How to Check Accounting File',
                'How to Submit Parent Feedback',
                'How to Message Teacher',
            ],
        ];
    }

    protected static function buildMessagesTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = ($role === 'teacher') ? '/teacher/messages' : '/parent/messages';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Direct Messaging, Edit/Unsend, DND & Faculty Quiet Hours**\n\n"
                . "🎯 **Layunin**: Ligtas na makipag-ugnayan sa pagitan ng mga Magulang at Guro (Adviser / Subject Teachers).\n"
                . "🔑 **Kailangan**: Parent Portal (`/parent/messages`) o Faculty Portal (`/teacher/messages`).\n\n"
                . "🪜 **Mga Tampok at Hakbang**:\n"
                . "1. **Buksan ang Messages**:\n   I-click ang **'Direct Messages'** / **'Messages'** sa sidebar o ang **'Messages'** tab sa mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Piliin ang Kausap at Magpadala**:\n   Pumili ng awtorisadong adviser/subject teacher (para sa Parent) o magulang ng estudyante (para sa Faculty) at magpadala ng mensahe o emoji reaction.\n"
                . "3. **15-Minute Edit, Delete for Me & Global Unsend**:\n   Maaari mong i-edit ang ipinadalang mensahe sa loob ng **15 minuto**, burahin para sa sarili (`Delete for Me`), o i-`Unsend` para sa parehong panig.\n"
                . "4. **Do Not Disturb (DND) & Faculty Quiet Hours**:\n   - Gamitin ang **🌙 Do Not Disturb (DND)** toggle sa top bar o mobile **'More'** sheet upang i-mute ang push alerts.\n   - May **Faculty Quiet Hours mula 6:00 PM hanggang 7:00 AM** (naka-6PM+ indicator sa mobile) kung kailan off-duty ang mga guro at sasagot sa susunod na school day.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Messages]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: Direct Messaging, Edit/Unsend Controls, DND & Quiet Hours**\n\n"
                . "🎯 **Objective**: Communicate securely between linked Parents and Faculty while respecting work-life boundaries.\n"
                . "🔑 **Prerequisites**: **Parent Portal** (`/parent/messages`) or **Faculty Portal** (`/teacher/messages`).\n\n"
                . "🪜 **Key Controls & Instructions**:\n"
                . "1. **Open Direct Messages**:\n   Click **'Direct Messages'** in the sidebar or tap the **'Messages'** tab in the mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Start a Consultation**:\n   Select an authorized adviser/subject teacher (for Parents) or a student's parent (for Faculty), compose your message, or react with emojis.\n"
                . "3. **Message Moderation (Edit & Unsend)**:\n   You have a **15-minute edit window** after sending, plus options to **Delete for Me**, **Unsend** globally, or archive/clear a conversation.\n"
                . "4. **Do Not Disturb (DND) & Quiet Hours**:\n   - Toggle **🌙 Do Not Disturb (DND)** in your portal header or mobile **`More`** sheet to mute mobile message push alerts.\n   - **Faculty Quiet Hours** apply daily from **6:00 PM to 7:00 AM** (indicated by the `6PM+` badge); off-hours inquiries are answered the next school morning.\n\n"
                . "👉 **Quick Action**: [Open Direct Messaging]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 22, 'title' => 'Parent-Faculty Messaging & Quiet Hours']],
            'suggestions' => [
                'How to Submit Parent Feedback',
                'How to View Grades',
                'How to Set Up Passkey 2FA',
                'Mobile Navigation Guide',
            ],
        ];
    }

    protected static function buildFeedbackTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = '/parent/feedback';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL (PARENT): Paano Magsumite at Mag-track ng Feedback & Support**\n\n"
                . "🎯 **Layunin**: Magpadala ng puna, mungkahi, o support concern at makita ang opisyal na tugon ng administrasyon.\n"
                . "🔑 **Kailangan**: Naka-login sa **Parent Portal** (`/parent/feedback`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Feedback & Support**:\n   Sa desktop sidebar i-click ang **'Feedback & Support'**, o sa mobile bottom bar i-tap ang **'More' ➔ 'Feedback & Support'** (`{$targetRoute}`).\n"
                . "2. **I-click ang Bagong Feedback Form**:\n   Pumunta sa create form (`/parent/feedback/create`).\n"
                . "3. **Piliin ang Kategorya at Rating**:\n   Pumili sa 5 kategorya (`Academic`, `Billing & Finance`, `Facilities`, `System/Portal`, `Other`), magbigay ng **1–5 star rating**, isulat ang mensahe, at i-submit.\n"
                . "4. **Subaybayan ang Status at Tugon**:\n   I-check ang status badge (`PENDING REVIEW` ➔ `UNDER REVIEW` ➔ `RESOLVED`) at basahin ang **Administration Response** card kapag nasagot na.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Parent Feedback]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL (PARENT): How to Submit & Track Feedback & Support**\n\n"
                . "🎯 **Objective**: Share suggestions, commendations, or support issues and monitor official responses from CCA.\n"
                . "🔑 **Prerequisites**: Signed in to the **Parent Portal** (`/parent/feedback`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open Feedback & Support**:\n   Click **'Feedback & Support'** in the sidebar or tap **'More' ➔ 'Feedback & Support'** on the mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Open the Submission Form**:\n   Click the button to submit new feedback (`/parent/feedback/create`).\n"
                . "3. **Select Category & Rating**:\n   Choose from the 5 categories (`Academic`, `Billing & Finance`, `Facilities`, `System/Portal`, `Other`), give a **1–5 star rating**, write your comments, and submit.\n"
                . "4. **Track Status & Reply**:\n   Check your submitted tickets on `/parent/feedback` as badges move from `PENDING REVIEW` ➔ `UNDER REVIEW` ➔ `RESOLVED` alongside the **Administration Response** box.\n\n"
                . "👉 **Quick Action**: [Open Feedback & Support]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 22, 'title' => 'Parent Feedback & Support Workflow']],
            'suggestions' => [
                'How to Message Teacher',
                'How to Pay Document Request',
                'How to View Child Grades',
                'Mobile Navigation Guide',
            ],
        ];
    }

    protected static function buildScheduleTutorial(string $role, bool $isTagalog): array
    {
        if ($role === 'teacher') {
            $targetRoute = '/teacher/schedule';
            if ($isTagalog) {
                $reply = "📘 **TUTORIAL (FACULTY): Teaching Schedule & Relief / Substitution Overlays**\n\n"
                    . "🎯 **Layunin**: Tingnan ang sariling teaching load schedule at anumang nakatalagang Relief / Substitution classes.\n"
                    . "🔑 **Kailangan**: Naka-login sa **Faculty Portal** (`{$targetRoute}`).\n\n"
                    . "🪜 **Mga Hakbang**:\n"
                    . "1. I-click ang **'Teaching Schedule'** sa sidebar o **'More' ➔ 'Teaching Schedule'** sa mobile (`{$targetRoute}`).\n"
                    . "2. Tingnan ang Weekly Timetable ng iyong regular na asignatura, silid-aralan, at oras.\n"
                    . "3. Kung may **Relief / Substitution** duty na nakatalaga para sa iyo (o kapag naka-leave ang ibang guro), makikita ito bilang hiwalay na overlay badge kasama ang `lesson_endorsement` notes.\n\n"
                    . "👉 **Mabilisang Aksyon**: [Buksan ang Teaching Schedule]({$targetRoute})";
            } else {
                $reply = "📘 **TUTORIAL (FACULTY): Teaching Schedule & Relief / Substitution Overlays**\n\n"
                    . "🎯 **Objective**: Review your assigned subject timetable alongside active Relief / Substitution duties and lesson endorsement notes.\n"
                    . "🔑 **Prerequisites**: Signed in to the **Faculty Portal** (`{$targetRoute}`).\n\n"
                    . "🪜 **Step-by-Step Instructions**:\n"
                    . "1. **Open Teaching Schedule**:\n   Click **'Teaching Schedule'** in the sidebar or tap **'More' ➔ 'Teaching Schedule'** on mobile (`{$targetRoute}`).\n"
                    . "2. **Inspect Your Teaching Load**:\n   View assigned grade levels, subjects, room numbers, and daily class blocks.\n"
                    . "3. **Review Relief / Substitution Overlays**:\n   Temporary cover assignments appear as distinct substitution overlays on your timetable with `lesson_endorsement` handoff instructions.\n\n"
                    . "👉 **Quick Action**: [Open Teaching Schedule]({$targetRoute})";
            }

            return [
                'reply' => $reply,
                'offerHandoff' => false,
                'sources' => [['document' => 'CCA Website & SIS', 'page' => 23, 'title' => 'Faculty Teaching Load & Substitution Schedule']],
                'suggestions' => [
                    'Homeroom Attendance Guide',
                    'How Teachers Encode Grades',
                    'How to Create Assignments',
                    'How to Message Parents',
                ],
            ];
        }

        $targetRoute = '/student/schedule';
        $parentNoteEn = ($role === 'parent')
            ? "\n\n📌 **Parent Note**: The Parent Portal does not have its own schedule page; please ask your child to open **Class Schedule** in the **Student Portal** (`/student/schedule`), or check campus hours (6:30 AM – 5:30 PM)."
            : '';
        $parentNoteTl = ($role === 'parent')
            ? "\n\n📌 **Paalala para sa Magulang**: Walang sariling schedule page ang Parent Portal; maaari itong tingnan sa **Student Portal** ng inyong anak (`/student/schedule`) o sundan ang campus hours (6:30 AM – 5:30 PM)."
            : '';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Tingnan ang Class Schedule at Routine Timetable**\n\n"
                . "🎯 **Layunin**: Makita ang lingguhang schedule ng Academic Subjects, silid-aralan, guro, at Routine Periods.\n"
                . "🔑 **Kailangan**: Naka-login sa **Student Portal** (`{$targetRoute}`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang My Schedule**:\n   I-click ang **'My Schedule'** sa sidebar o i-tap ang **'Schedule'** tab sa mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Pumili ng Display Mode**:\n   Lumipat sa pagitan ng **Weekly Grid** (Lunes–Biyernes) o **List View**.\n"
                . "3. **Suriin ang Subjects vs. Routines**:\n   Makikita ang assigned teacher at room number sa bawat Academic Subject, hiwalay sa non-academic Routine periods (Flag Ceremony, Recess, Lunch, Dismissal)."
                . $parentNoteTl . "\n\n"
                . "👉 **Mabilisang Aksyon**: [Tingnan ang Class Schedule]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to View Class Schedules & Weekly Timetables**\n\n"
                . "🎯 **Objective**: Check daily subject hours, assigned rooms, teachers, and institutional routine blocks.\n"
                . "🔑 **Prerequisites**: Signed in to the **Student Portal** (`{$targetRoute}`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open My Schedule**:\n   Click **'My Schedule'** in the sidebar or tap the **'Schedule'** tab on the mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Switch Between Weekly Grid & List View**:\n   Use the view toggle to inspect the full Monday–Friday grid or sequential daily list.\n"
                . "3. **Review Subjects vs. Routine Periods**:\n   Each Academic Subject block lists the instructor and room assignment, distinct from Routine intervals (Flag Ceremony, Recess, Lunch, Dismissal)."
                . $parentNoteEn . "\n\n"
                . "👉 **Quick Action**: [View Student Schedule]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 21, 'title' => 'Curriculum Timetable & Routine Architecture']],
            'suggestions' => [
                'How to View Grades',
                'How to Check Assignments',
                'How to Check Attendance',
                'Mobile Navigation Guide',
            ],
        ];
    }

    protected static function buildPasswordTutorial(string $role, bool $isTagalog): array
    {
        $changeRoute = '/change-password';
        $settingsRoute = match ($role) {
            'student' => '/student/settings',
            'parent'  => '/parent/settings',
            'teacher' => '/teacher/settings',
            default   => '/settings',
        };

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Magpalit ng Password o Mag-recover ng Account**\n\n"
                . "🎯 **Layunin**: Palitan ang iyong kasalukuyang password o i-recover ang account kung nakalimutan ang password.\n"
                . "🔑 **Kailangan**: Nakarehistrong email address sa CCA.\n\n"
                . "🪜 **Pagpapalit ng Password (Kapag Naka-login)**:\n"
                . "1. Pumunta sa **Settings & 2FA** (`{$settingsRoute}`) o direktang buksan ang **Change Password** page (`{$changeRoute}`).\n"
                . "2. Ilagay ang iyong **Current Password**, pagkatapos ay ang bagong password (at least 8 characters na may letters at numbers).\n"
                . "3. I-save ang pagbabago.\n\n"
                . "🪜 **Pag-recover ng Nakalimutang Password (Kapag Naka-logout)**:\n"
                . "1. Pumunta sa `/login`, piliin ang tamang portal (**Student**, **Parent**, o **Faculty**), at i-click ang **'Forgot Password?'** (`/forgot-password`).\n"
                . "2. Ilagay ang iyong registered email address at pindutin ang reset link na darating sa inbox.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Change Password]({$changeRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to Change Your Password or Recover Your Account**\n\n"
                . "🎯 **Objective**: Update your portal password securely or reset a forgotten password.\n"
                . "🔑 **Prerequisites**: Registered email address on record with CCA.\n\n"
                . "🪜 **Changing Password (While Logged In)**:\n"
                . "1. Open **Settings & 2FA** (`{$settingsRoute}`) from the sidebar (or mobile `More` ➔ `Settings & 2FA`), or visit the **Change Password** page directly (`{$changeRoute}`).\n"
                . "2. Enter your **Current Password** and your new password (at least 8 characters with mixed letters and digits).\n"
                . "3. Submit to update your credentials immediately.\n\n"
                . "🪜 **Recovering a Forgotten Password (Logged Out)**:\n"
                . "1. Go to `/login`, choose your designated portal (**Student**, **Parent**, or **Faculty**), and click **'Forgot Password?'** (`/forgot-password`).\n"
                . "2. Enter your registered email address and follow the emailed reset link.\n\n"
                . "👉 **Quick Action**: [Open Change Password]({$changeRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 20, 'title' => 'Account Security & Credential Management']],
            'suggestions' => [
                'How to Set Up Passkey 2FA',
                'Portal Login Guide',
                'How to View Grades',
                'Mobile Navigation Guide',
            ],
        ];
    }

    protected static function buildSecurity2FATutorial(string $role, bool $isTagalog): array
    {
        $settingsRoute = match ($role) {
            'student' => '/student/settings',
            'parent'  => '/parent/settings',
            'teacher' => '/teacher/settings',
            default   => '/settings',
        };

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Biometric Passkey 2FA, Digital ID Cards, Child Switcher & Alerts**\n\n"
                . "🎯 **Layunin**: I-secure ang iyong portal gamit ang Touch ID / Face ID / Windows Hello Passkey, tingnan ang Digital ID Card, gamitin ang Child Switcher, at buksan ang Notifications.\n\n"
                . "🪜 **Pag-setup ng Biometric Passkey (2FA)**:\n"
                . "1. Mag-login sa iyong portal at buksan ang **'Settings & 2FA'** sa sidebar o mobile **`More` ➔ `Settings & 2FA`** (`{$settingsRoute}`).\n"
                . "2. I-click ang button para mag-register ng bagong **Passkey / Biometric Device** at sundin ang prompt ng iyong telepono o laptop (Touch ID, Face ID, fingerprint, o Windows Hello).\n"
                . "3. Sa susunod na pag-login, kailanganin munang beripikahin ang Passkey bago mabuksan ang dashboard. Maaari ring mag-remove ng lumang device sa parehong page.\n\n"
                . "🪪 **Digital ID Cards, Child Switcher & Notifications**:\n"
                . "• **Digital School ID**: Para sa Student (`/student/id-card`) at Faculty (`/teacher/id-card`) via sidebar o mobile `More`.\n"
                . "• **Notifications & Web Push**: Tingnan ang alerts sa `/notifications` at aprubahan ang browser/PWA notifications.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Settings & 2FA]({$settingsRoute})";
        } else {
            $reply = "📘 **TUTORIAL: Biometric Passkey 2FA, Digital ID Cards, Child Switcher & Alerts**\n\n"
                . "🎯 **Objective**: Protect your portal account with WebAuthn Passkeys, view Digital ID Cards, switch between linked children (Parents), and manage notifications.\n\n"
                . "🪜 **Setting Up Biometric 2FA / Passkeys**:\n"
                . "1. Open **'Settings & 2FA'** in your sidebar or tap **`More` ➔ `Settings & 2FA`** in mobile view (`{$settingsRoute}`).\n"
                . "2. Click **Add Passkey / Register Biometric Device** and complete your device prompt (Touch ID, Face ID, fingerprint, or Windows Hello).\n"
                . "3. Future logins verify your Passkey before accessing protected portal pages. You can remove individual devices or clear keys anytime on the same page.\n\n"
                . "🪪 **Digital IDs & Alerts**:\n"
                . "• **Digital ID Cards**: Students (`/student/id-card`) and Faculty (`/teacher/id-card`) can display official IDs anytime.\n"
                . "• **PWA Push & Alerts Center** (`/notifications`): Review academic, billing, and message notifications.\n\n"
                . "👉 **Quick Action**: [Open Settings & 2FA]({$settingsRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 20, 'title' => 'Passkey 2FA, ID Cards & Notifications']],
            'suggestions' => [
                'How to Change Password',
                'Mobile Navigation Guide',
                'How to View Grades',
                'How to Check Attendance',
            ],
        ];
    }

    protected static function buildMobileNavTutorial(string $role, bool $isTagalog): array
    {
        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Gamitin ang Mobile Bottom Navigation at 'More' Menu**\n\n"
                . "🎯 **Layunin**: Mabilis na mag-navigate sa cellphone o tablet gamit ang 5-tab fixed bottom bar at **`Quick Services`** / **`Quick Links`** slide-up sheet.\n\n"
                . "🪜 **Gabay Bawat View**:\n"
                . "• **Public Website** (`/`): May `Home`, `Academics`, `Admissions`, `Updates`, at **`More`** (`About Us`, `Contact Us`, `Calendar`, `Handbook`, `Terms`, `Privacy`, `Portal Login` / `My Portal`).\n"
                . "• **Student Portal**: `Home`, `Grades`, `Schedule`, `Tasks` (Assignments), at **`More`** (`Tuition & Ledger`, `Document Requests`, `Announcements`, `School ID Card`, `My Attendance`, `Settings & 2FA`, `Notifications`, `Portal Tour`, `Logout`).\n"
                . "• **Parent Portal**: `Home`, `Grades`, `Tuition`, `Messages`, at **`More`** (may **DND** toggle, `Document Requests`, `Announcements`, `Feedback & Support`, `My Profile`, `Attendance`, `Settings & 2FA`, `Notifications`, `Logout`).\n"
                . "• **Faculty Portal**: `Home`, `Grades`, `Classes`, `Messages`, at **`More`** (may **DND** toggle, `Teaching Schedule`, `My Profile`, `Faculty ID Card`, `Daily Attendance`, `Settings & 2FA`, `Notifications`, `Logout`).";
        } else {
            $reply = "📘 **TUTORIAL: How to Use the Mobile Bottom Navigation & `More` Menu**\n\n"
                . "🎯 **Objective**: Navigate smoothly on phones and tablets using the 5-tab bottom bar and **`More` (`Quick Services` / `Quick Links`)** slide-up drawer.\n\n"
                . "🪜 **Tabs & Slide-Up Sheet by View**:\n"
                . "• **Public Website** (`/`): `Home`, `Academics`, `Admissions`, `Updates`, plus **`More`** (`About Us`, `Contact Us`, `Calendar`, `Handbook`, `Terms`, `Privacy`, `Portal Login` / `My Portal`).\n"
                . "• **Student Portal**: `Home`, `Grades`, `Schedule`, `Tasks` (Assignments), plus **`More`** (`Tuition & Ledger`, `Document Requests`, `Announcements`, `School ID Card`, `My Attendance`, `Settings & 2FA`, `Notifications`, `Portal Tour`, `Logout`).\n"
                . "• **Parent Portal**: `Home`, `Grades`, `Tuition`, `Messages`, plus **`More`** (includes **DND** toggle, `Document Requests`, `Announcements`, `Feedback & Support`, `My Profile`, `Attendance`, `Settings & 2FA`, `Notifications`, `Logout`).\n"
                . "• **Faculty Portal**: `Home`, `Grades`, `Classes`, `Messages`, plus **`More`** (includes **DND** toggle, `Teaching Schedule`, `My Profile`, `Faculty ID Card`, `Daily Attendance`, `Settings & 2FA`, `Notifications`, `Logout`).";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 20, 'title' => 'Mobile Bottom Navigation Architecture']],
            'suggestions' => [
                'How to View Grades',
                'How to Check Assignments',
                'How to Set Up Passkey 2FA',
                'How to Submit Parent Feedback',
            ],
        ];
    }

    protected static function buildGradeEncodingTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = '/teacher/grades';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL (FACULTY): Paano Mag-encode ng 3-Term Grades sa DepEd SF9**\n\n"
                . "🎯 **Layunin**: Magpasok ng raw assessment scores para sa **Term 1, Term 2, o Term 3**, gamitin ang CSV template import/export, at i-apply ang automatic DepEd transmutation.\n"
                . "🔑 **Kailangan**: Faculty Portal account na may assigned teaching loads (`{$targetRoute}`).\n\n"
                . "🪜 **Mga Hakbang (Step-by-Step)**:\n"
                . "1. **Buksan ang Grade Encoding**:\n   I-click ang **'Grade Encoding'** sa sidebar o i-tap ang **'Grades'** tab sa mobile (`{$targetRoute}`).\n"
                . "2. **Piliin ang Subject Load & Term (Term 1–Term 3)**:\n   Piliin ang klase, asignatura, at grading term (**Term 1**, **Term 2**, o **Term 3**) upang buksan ang encoding sheet.\n"
                . "3. **I-encode o I-import ang Scores**:\n   Ilagay ang raw scores para sa **Written Works (WW)**, **Performance Tasks (PT)**, at **Term Assessment**—o mag-download ng CSV template, sagutan offline, at i-upload via spreadsheet import (maaari ring mag-encode direkta sa SF9 Master Sheet).\n"
                . "4. **Automatic DepEd Transmutation & Save**:\n   Kusa nang kinokwenta ng system ang transmuted Term Grade (DepEd Order No. 015, s. 2026 o Zero-Based mode) at ang Final Rating (`(T1 + T2 + T3) / 3`). I-click ang **Save** upang mailathala sa student/parent SF9 records.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Faculty Gradebook]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL (FACULTY): How Teachers Encode 3-Term Grades in DepEd SF9**\n\n"
                . "🎯 **Objective**: Record summative scores across **Term 1, Term 2, and Term 3**, export/import grading spreadsheets, and compute automatic DepEd transmuted Term Grades.\n"
                . "🔑 **Prerequisites**: Faculty Portal account with assigned teaching loads (`{$targetRoute}`).\n\n"
                . "🪜 **Step-by-Step Instructions**:\n"
                . "1. **Open Grade Encoding**:\n   Click **'Grade Encoding'** on the desktop sidebar or tap **'Grades'** in the mobile bottom bar (`{$targetRoute}`).\n"
                . "2. **Select Teaching Load**:\n   Pick your assigned grade section and subject to enter the DepEd Term Gradebook.\n"
                . "3. **Choose Grading Term (Term 1–Term 3) & Encode Scores**:\n   Pick **Term 1, Term 2, or Term 3** and enter raw **Written Works (WW)**, **Performance Tasks (PT)**, and **Term Assessment** scores—or export the CSV template, or enter terms/Final Rating directly in the SF9 Master Sheet (`view-sf9`).\n"
                . "4. **Automatic Transmutation & Save**:\n   The gradebook applies DepEd Order No. 015, s. 2026 adjusted transmutation (or Zero-Based mode) and averages all 3 terms (`(T1 + T2 + T3) / 3`) before saving.\n\n"
                . "👉 **Quick Action**: [Open Faculty Gradebook]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website & SIS', 'page' => 23, 'title' => 'DepEd SF9 Gradebook & Transmutation']],
            'suggestions' => [
                'How to Create and Grade Assignments',
                'Homeroom Attendance Guide',
                'Teacher Schedule & Substitution',
                'How to Message Parents',
            ],
        ];
    }

    protected static function buildEnrollmentTutorial(string $role, bool $isTagalog): array
    {
        $targetRoute = '/admissions';

        if ($isTagalog) {
            $reply = "📘 **TUTORIAL: Paano Mag-enroll Online sa Christ Centered Academy**\n\n"
                . "🎯 **Layunin**: Magsumite ng aplikasyon para sa Preschool (Kindergarten K1/K2) o Elementary (Grades 1–6).\n"
                . "🔑 **Kailangan**: PSA Birth Certificate at pinakahuling Form 138 (para sa transferees).\n\n"
                . "🪜 **Mga Hakbang sa Enrollment (5-Step Flow)**:\n"
                . "1. **Pumunta sa Admissions Page**: I-click ang **'Admissions'** sa navigation o buksan ang `{$targetRoute}`.\n"
                . "2. **Hakbang 1 – Mga Dokumento**: Ihanda ang PSA Birth Certificate, 2×2 ID photos, at Form 138 / Report Card.\n"
                . "3. **Hakbang 2 – Readiness Evaluation**: Simpleng diagnostic assessment para sa Kindergarten o grade placement review para sa transferees.\n"
                . "4. **Hakbang 3 – Piliin ang Payment Plan**: **Full Cash** (may early cash discount) o **Monthly Installment** (PHP 5,000 OSF down payment + 9 hulog tuwing ika-15 ng buwan).\n"
                . "5. **Hakbang 4 & 5 – Settlement & Account Activation**: Matapos ma-settle sa Business Office at ma-verify, matatanggap ang portal login credentials at section placement.\n\n"
                . "👉 **Mabilisang Aksyon**: [Buksan ang Online Admissions Page]({$targetRoute})";
        } else {
            $reply = "📘 **TUTORIAL: How to Enroll Online at Christ Centered Academy**\n\n"
                . "🎯 **Objective**: Complete admissions application for Preschool (Kindergarten K1/K2) or Elementary (Grades 1–6).\n"
                . "🔑 **Prerequisites**: PSA Birth Certificate and most recent Form 138 Report Card (for transferees).\n\n"
                . "🪜 **5-Step Admissions Workflow**:\n"
                . "1. **Visit Admissions**: Click **'Admissions'** in the main header/mobile bar or visit `{$targetRoute}`.\n"
                . "2. **Step 1 – Document Preparation**: Submit PSA Birth Certificate, 2×2 ID photos, and Form 138 / Good Moral Certificate.\n"
                . "3. **Step 2 – Readiness Evaluation**: Complete the Kindergarten diagnostic assessment or transferee placement check.\n"
                . "4. **Step 3 – Select Tuition Scheme**: Choose **Full Cash Payment** (with cash discounts) or **Monthly Installment** (Php 5,000 OSF down payment + 9 monthly dues every 15th).\n"
                . "5. **Steps 4 & 5 – Payment & Activation**: Settle registration fees at the Business Office to receive portal credentials and class placement.\n\n"
                . "👉 **Quick Action**: [Open Admissions Page]({$targetRoute})";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Admissions Prospectus', 'page' => 8, 'title' => '5-Step Admission & Registration Workflow']],
            'suggestions' => [
                'Preschool (Kindergarten)',
                'Elementary (Grades 1 to 6)',
                'Tuition & Payment Plans',
                'Portal Login Guide',
            ],
        ];
    }
}
