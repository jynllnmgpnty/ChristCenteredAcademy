/**
 * e-CCA Portal Interactive Multi-Page & Per-Page Product Tour Engine
 * Powered by Driver.js with Christ-Centered Academy Design Tokens
 *
 * Supports: Student Portal, Parent Portal, and Faculty (Teacher) Portal
 * Features:
 *  - Per-page deep tutorials: Tutors every function on the active page & sub-views.
 *  - Multi-page action-driven flow: Gated navigation between pages with automatic resumption.
 *  - Responsive DOM resolution: Automatically binds to visible desktop or mobile elements.
 *  - Crystal-clear unblurred target elements with high-contrast CCA Navy & Gold cue badges.
 */

import { driver } from 'driver.js';
import '../css/portal-tour.css';

const MULTIPAGE_STORAGE_KEY = 'cca_multipage_tour';

/**
 * Close any open mobile drawers, bottom sheets, or topbar dropdowns before measuring DOM targets
 */
function closeMobileOverlays() {
    // 1. Close mobile "More" bottom sheet if open
    document.body.classList.remove('portal-sheet-open');
    const sheet = document.getElementById('portalSheet');
    if (sheet) {
        sheet.classList.remove('open');
        sheet.setAttribute('aria-hidden', 'true');
    }
    const scrim = document.getElementById('portalScrim');
    if (scrim) {
        scrim.classList.remove('open');
    }
    const moreBtn = document.getElementById('portalMoreBtn');
    if (moreBtn) {
        moreBtn.setAttribute('aria-expanded', 'false');
    }

    // 2. Close mobile sidebar drawer if open
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    if (sidebar && sidebar.classList.contains('open')) {
        sidebar.classList.remove('open');
    }
    if (overlay && overlay.classList.contains('active')) {
        overlay.classList.remove('active');
    }

    // 3. Close topbar popovers if open
    document.getElementById('notification-dropdown')?.classList.remove('open');
    document.getElementById('user-profile-dropdown')?.classList.remove('open');
}

/**
 * Check if a DOM element is genuinely visible on the active viewport
 */
function isTrulyVisible(el) {
    if (!el || !(el instanceof Element)) return false;

    const isMobile = window.innerWidth < 1024;

    // Exclude elements inside the desktop sidebar when on mobile (< 1024px) and sidebar is closed
    if (isMobile && el.closest('#sidebar') && !el.closest('#sidebar.open')) {
        return false;
    }

    // Exclude elements inside the mobile "More" bottom sheet when the sheet is closed
    if (el.closest('#portalSheet') && !document.body.classList.contains('portal-sheet-open')) {
        return false;
    }

    const style = window.getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0) {
        return false;
    }

    const rect = el.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) {
        return false;
    }

    // Reject elements translated off-screen horizontally (e.g., off-canvas drawers)
    if (rect.right <= 0 || rect.left >= window.innerWidth) {
        return false;
    }

    return true;
}

/**
 * Helper to resolve the best visible target element from an array or comma-separated list of selectors.
 * Automatically transitions between desktop sidebar/tables, mobile bottom nav/cards, and on-page sections.
 */
function resolveTarget(selectors) {
    if (!selectors) return null;
    if (!Array.isArray(selectors)) selectors = [selectors];

    for (const rawSelector of selectors) {
        if (!rawSelector || typeof rawSelector !== 'string') continue;
        const subSelectors = rawSelector.split(',').map(s => s.trim()).filter(Boolean);
        for (const sel of subSelectors) {
            try {
                const nodes = document.querySelectorAll(sel);
                for (const el of nodes) {
                    if (isTrulyVisible(el)) {
                        return el;
                    }
                }
            } catch (e) {
                // Ignore invalid selector syntax
            }
        }
    }
    return null;
}

/**
 * Determine current portal page key from the URL path, query parameters, and page state
 */
function getCurrentPageKey() {
    const path = window.location.pathname.toLowerCase();
    const search = window.location.search.toLowerCase();

    if (path.includes('/notifications')) return 'notifications';
    if (path.includes('/change-password')) return 'change-password';
    if (path.includes('/settings')) return 'settings';
    if (path.includes('/id-card')) return 'id-card';
    if (path.includes('/profile')) return 'profile';
    if (path.includes('/accounting-file')) return 'accounting-file';

    if (path.includes('/feedback/create')) return 'feedback-create';
    if (path.includes('/feedback')) return 'feedback';

    if (path.includes('/assignments') || path.includes('/classroom')) {
        if (path.includes('/submissions')) return 'assignments-submissions';
        if (path.includes('/create') || path.includes('/edit')) return 'assignments-form';
        if (search.includes('subject_load_id=') || search.includes('class_id=') || document.querySelector('.classroom-hero')) {
            return 'assignments-stream';
        }
        return 'assignments';
    }

    if (path.includes('/grades')) {
        if (
            document.querySelector('.locked-card') ||
            document.title.toLowerCase().includes('grades locked') ||
            ( !document.querySelector('#grade-card-shield-container') &&
              !document.querySelector('.unified-console-wrap') &&
              !document.querySelector('.sf9-sheet') &&
              document.body.innerText.includes('Academic Records Locked') )
        ) {
            return 'grades-locked';
        }
        return 'grades';
    }

    if (path.includes('/attendance')) return 'attendance';
    if (path.includes('/schedule')) return 'schedule';
    if (path.includes('/documents')) return 'documents';
    if (path.includes('/payments') || path.includes('/billing')) return 'payments';
    if (path.includes('/messages') || path.includes('/chat')) return 'messages';
    if (path.includes('/announcements')) return 'announcements';
    if (path.includes('/dashboard')) return 'dashboard';

    return 'dashboard';
}

/**
 * Normalize role string ('teacher', 'student', 'parent')
 */
function getNormalizedRole(rawRole) {
    const r = (rawRole || '').toLowerCase();
    if (r === 'faculty') return 'teacher';
    return r;
}

/**
 * Helper to resolve a navigation target for multi-page tour steps on both Desktop and Mobile
 */
function resolveNavTarget(desktopHrefPart, mobileTabHrefPart, extraSelectors = []) {
    const isMobile = window.innerWidth < 1024;
    if (isMobile) {
        return resolveTarget([
            ...extraSelectors,
            mobileTabHrefPart ? `.portal-bnav-item[href*="${mobileTabHrefPart}"]` : null,
            `a[href*="${desktopHrefPart}"]`,
            '#portalMoreBtn',
            '.portal-bnav'
        ]);
    }
    return resolveTarget([
        `.sidebar-nav a[href*="${desktopHrefPart}"]`,
        ...extraSelectors,
        `a[href*="${desktopHrefPart}"]`
    ]);
}

/**
 * Return comprehensive, function-by-function tutorial steps for the current page and role
 */
function getPageTutorialSteps(rawRole, pageKey) {
    const role = getNormalizedRole(rawRole);
    const isMobile = window.innerWidth < 1024;
    const dashboardUrl = `/${role}/dashboard`;

    // =========================================================================
    // SHARED PORTAL VIEWS (ID CARD, SETTINGS, NOTIFICATIONS, CHANGE PASSWORD)
    // =========================================================================
    if (pageKey === 'id-card') {
        const nextUrl = role === 'student' ? '/student/settings' : (role === 'teacher' ? '/teacher/profile' : dashboardUrl);
        const nextLabel = role === 'student' ? 'Settings & 2FA' : (role === 'teacher' ? 'My Faculty Profile' : 'Dashboard');
        return [
            {
                element: resolveTarget(['.id-stage', '.id-card-scene', '.id-page-wrapper']),
                popover: {
                    title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#ffde1b;"></i> Official 3D Digital ID Card',
                    description: 'Inspect your official Christ-Centered Academy identification card with live verification QR code, school year validity, and emergency details.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['#btnFlipCard', '.id-toolbar', '.btn-flip']),
                popover: {
                    title: '<i data-lucide="rotate-cw" style="width:18px;height:18px;color:#2563eb;"></i> Flip Front/Back &amp; Print PVC Card',
                    description: 'Click "Flip ID Card" (or tap the card directly) to view the reverse side, or click "Print Official ID" for a CR80 PVC-ready layout.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveNavTarget(`${role}/settings`, null, ['.portal-back-btn', '.id-toolbar']),
                popover: {
                    title: `<i data-lucide="compass" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: ${nextLabel}`,
                    description: `Continue the tour to explore ${nextLabel}!`,
                    side: isMobile ? 'top' : 'right',
                    align: 'start'
                },
                data: {
                    isAction: true,
                    actionText: `Click to proceed to ${nextLabel}`,
                    targetUrl: nextUrl
                }
            }
        ];
    }

    if (pageKey === 'settings') {
        return [
            {
                element: resolveTarget(['.settings-hero-card', '.settings-container']),
                popover: {
                    title: '<i data-lucide="user-check" style="width:18px;height:18px;color:#ffde1b;"></i> Account Identity &amp; Password Security',
                    description: 'Review your verified portal account badge, registered email address, and use the "Change Password" button anytime to update your credentials.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['#pwaPushCard', '.cca-settings-card:first-of-type']),
                popover: {
                    title: '<i data-lucide="bell-ring" style="width:18px;height:18px;color:#2563eb;"></i> Phone Push Notifications (e-CCA App)',
                    description: 'Enable instant mobile push notifications on your phone or browser so you never miss urgent grade releases, billing reminders, or announcements.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['#tourSettingsCard']),
                popover: {
                    title: '<i data-lucide="compass" style="width:18px;height:18px;color:#f59e0b;"></i> On-Demand Portal Tour Launcher',
                    description: 'Need a refresher on any portal feature later? You can relaunch the interactive walkthrough from here or from the top navigation bar at any time.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['#btnRegisterPasskey', '.cca-settings-card:last-of-type']),
                popover: {
                    title: '<i data-lucide="fingerprint" style="width:18px;height:18px;color:#16a34a;"></i> Biometric 2FA (Touch ID / Face ID / Windows Hello)',
                    description: 'Protect your account with hardware-backed passkeys! Register your fingerprint, facial recognition, or device PIN for passwordless second-factor security.',
                    side: 'top',
                    align: 'center'
                }
            },
            {
                element: resolveNavTarget('notifications', null, ['#notification-bell-btn', '.portal-back-btn']),
                popover: {
                    title: '<i data-lucide="bell" style="width:18px;height:18px;color:#cf0707;"></i> Next Stop: Notifications Center',
                    description: 'Let\'s visit the central Notifications Center to see how all system alerts are organized!',
                    side: isMobile ? 'top' : 'bottom',
                    align: 'end'
                },
                data: {
                    isAction: true,
                    actionText: 'Click to open the Notifications Center',
                    targetUrl: '/notifications'
                }
            }
        ];
    }

    if (pageKey === 'notifications') {
        return [
            {
                element: resolveTarget(['.notif-header-card', '.notifications-center-container']),
                popover: {
                    title: '<i data-lucide="bell" style="width:18px;height:18px;color:#ffde1b;"></i> System &amp; Portal Notifications Hub',
                    description: 'Your unified feed for academic releases, tuition reminders, document statuses, and school bulletins. Mark all as read or clear read history in one click.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['.notif-stats-grid']),
                popover: {
                    title: '<i data-lucide="filter" style="width:18px;height:18px;color:#2563eb;"></i> Category Filter Badges',
                    description: 'Filter your notifications by category: All Updates, Academics, Billing & Tuition, Documents, or Campus Announcements.',
                    side: 'bottom',
                    align: 'center'
                }
            },
            {
                element: resolveTarget(['.notif-toolbar', '.status-tabs']),
                popover: {
                    title: '<i data-lucide="check-check" style="width:18px;height:18px;color:#16a34a;"></i> Read / Unread Status Tabs',
                    description: 'Switch between All Items, Unread Only, and Read History to focus on new updates.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: resolveTarget(['.notif-stream-container', '.notif-card']),
                popover: {
                    title: '<i data-lucide="sparkles" style="width:18px;height:18px;color:#f59e0b;"></i> Interactive Notification Cards',
                    description: 'Click any notification card\'s action link to jump directly to the relevant report card, billing statement, or classroom task!',
                    side: 'top',
                    align: 'center'
                }
            },
            {
                element: resolveNavTarget(`${role}/dashboard`, `${role}/dashboard`, ['.portal-bnav-item:first-child']),
                popover: {
                    title: '<i data-lucide="home" style="width:18px;height:18px;color:#16a34a;"></i> Complete Full Portal Tour',
                    description: 'You\'ve explored the entire portal! Click to return to your Dashboard.',
                    side: isMobile ? 'top' : 'right',
                    align: 'start'
                },
                data: {
                    isAction: true,
                    actionText: 'Click to complete the tour and return to your Dashboard',
                    targetUrl: dashboardUrl,
                    isTourEnd: true
                }
            }
        ];
    }

    if (pageKey === 'change-password') {
        return [
            {
                element: resolveTarget(['.auth-card', 'form', 'body']),
                popover: {
                    title: '<i data-lucide="key" style="width:18px;height:18px;color:#ffde1b;"></i> Set Personal Password',
                    description: 'Enter your current password and choose a strong new personal password meeting all security requirements to protect your portal account.',
                    side: 'bottom',
                    align: 'center'
                }
            }
        ];
    }

    // =========================================================================
    // 1. STUDENT PORTAL PER-PAGE TUTORIALS
    // =========================================================================
    if (role === 'student') {
        if (pageKey === 'dashboard') {
            return [
                {
                    element: resolveTarget(['.student-hero-banner', '.portal-hero-banner', '.student-hero-info', '.topbar-user']),
                    popover: {
                        title: '<i data-lucide="sparkles" style="width:18px;height:18px;color:#ffde1b;"></i> Student Cockpit &amp; Identity',
                        description: 'Your personalized cockpit header. Verify your Student ID, DepEd LRN, Grade Level, and live enrollment status.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.student-id-pill-btn', 'a[href*="student/id-card"]', '.cca-service-card']),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#2563eb;"></i> Official QR Student ID Card',
                        description: 'Access your official QR-coded, 3D flippable CCA Student ID card for campus verification and printing.',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.portal-services-grid', '.cca-service-card.card-grades']),
                    popover: {
                        title: '<i data-lucide="layout-grid" style="width:18px;height:18px;color:#f59e0b;"></i> Quick Services Launchpad',
                        description: 'Jump directly to your Report Card (SF9), Class Schedule, Attendance, Subject Classrooms, Financial Ledger, Document Requests, and Announcements.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.workspace-two-col', '.modern-panel-card']),
                    popover: {
                        title: '<i data-lucide="bar-chart-3" style="width:18px;height:18px;color:#16a34a;"></i> Live Academic &amp; Tuition Panels',
                        description: 'View your General Average, term-by-term marks, and live tuition balance summary right from your dashboard.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#notification-bell-btn', '.topbar-notification', '.topbar-right']),
                    popover: {
                        title: '<i data-lucide="bell" style="width:18px;height:18px;color:#cf0707;"></i> Live Notifications Bell',
                        description: 'Stay updated with grade postings, homework deadlines, and campus announcements. Click the Bell icon now to test live alerts!',
                        side: 'bottom',
                        align: 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Bell icon above to test live alerts',
                        targetUrl: null
                    }
                },
                {
                    element: resolveTarget(['#chatbot-toggle', '.chatbot-toggle', '#chatbot-wrapper']),
                    popover: {
                        title: '<i data-lucide="bot" style="width:18px;height:18px;color:#2563eb;"></i> CCA Academic Assistant AI',
                        description: 'Have questions about school policies, uniform codes, or grading criteria? Click the floating mascot to chat with our AI handbook assistant!',
                        side: isMobile ? 'top' : 'left',
                        align: isMobile ? 'center' : 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Chatbot mascot to test the assistant',
                        targetUrl: null,
                        isChatbot: true
                    }
                },
                {
                    element: resolveNavTarget('student/grades', 'grades', ['.cca-service-card.card-grades']),
                    popover: {
                        title: '<i data-lucide="award" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: Official SF9 Report Card',
                        description: 'Inspect your quarterly ratings, general average, and DepEd Form 138 report card. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "My Grades" to open your report card',
                        targetUrl: '/student/grades'
                    }
                }
            ];
        }

        if (pageKey === 'grades') {
            return [
                {
                    element: resolveTarget(['.no-print', '.portal-back-btn']),
                    popover: {
                        title: '<i data-lucide="calendar" style="width:18px;height:18px;color:#07095a;"></i> Academic Year Report Card Header',
                        description: 'Switch between enrolled Academic Years to inspect current or historical report cards.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.privacy-warning-banner', '#grade-card-shield-container', '.grade-card-shield-wrapper']),
                    popover: {
                        title: '<i data-lucide="shield-alert" style="width:18px;height:18px;color:#cf0707;"></i> Anti-Capture Privacy Protection',
                        description: 'Your official DepEd Progress Report Card (SF 9) is protected by an anti-screenshot privacy shield under the Data Privacy Act of 2012.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#grade-card-shield-container', '.sf9-sheet', 'table']),
                    popover: {
                        title: '<i data-lucide="award" style="width:18px;height:18px;color:#f59e0b;"></i> Official DepEd SF9 Progress Report Card',
                        description: 'Review your Term 1, Term 2, and Term 3 marks, Final Rating, General Average, and Core Values evaluations.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/attendance', 'attendance'),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Daily Attendance',
                        description: 'Track your daily roll-call records and monthly attendance calendar. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "My Attendance" to proceed',
                        targetUrl: '/student/attendance'
                    }
                }
            ];
        }

        if (pageKey === 'grades-locked') {
            return [
                {
                    element: resolveTarget(['.card', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="lock" style="width:18px;height:18px;color:#f59e0b;"></i> Academic Records Locked Notice',
                        description: 'When there is an unsettled financial balance on your account, online viewing of the SF9 Report Card is temporarily paused until cleared with the Finance Office.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/payments', null, ['.btn-navy']),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#16a34a;"></i> Check Financial Record',
                        description: 'Click to review your fee breakdown and remaining balance.',
                        side: 'bottom',
                        align: 'center'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to view your Financial Record',
                        targetUrl: '/student/payments'
                    }
                }
            ];
        }

        if (pageKey === 'attendance') {
            return [
                {
                    element: resolveTarget(['.today', '.today-status-card', '.student-att-container']),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Today\'s Roll-Call Status',
                        description: 'Real-time daily status recorded by your homeroom advisor: Present, Late / Tardy, Absent, or Excused.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.stats', '.att-stats-grid', '.attendance-stats-grid']),
                    popover: {
                        title: '<i data-lucide="bar-chart-3" style="width:18px;height:18px;color:#07095a;"></i> Attendance Performance Metrics',
                        description: 'Track your overall attendance percentage, total present days, tardiness count, and absences for this school year.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.main-grid', '.cal-grid', '.card-box']),
                    popover: {
                        title: '<i data-lucide="calendar" style="width:18px;height:18px;color:#2563eb;"></i> Monthly Calendar &amp; Subject Log',
                        description: 'Inspect color-coded status dots on the monthly calendar alongside your chronological subject attendance log.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/assignments', 'assignments'),
                    popover: {
                        title: '<i data-lucide="clipboard-list" style="width:18px;height:18px;color:#8b5cf6;"></i> Next Stop: My Classes &amp; Reminders',
                        description: 'Check active homework, study modules, and subject classrooms. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "My Classes" to proceed',
                        targetUrl: '/student/assignments'
                    }
                }
            ];
        }

        if (pageKey === 'assignments') {
            return [
                {
                    element: resolveTarget(['.classroom-grid', '.classroom-card', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="book-open" style="width:18px;height:18px;color:#2563eb;"></i> Enrolled Subject Classrooms',
                        description: 'All subjects for your current grade level appear here with your assigned faculty instructor and course code.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.classroom-badges-row', '.metric-badge', '.classroom-card:first-child']),
                    popover: {
                        title: '<i data-lucide="check-circle" style="width:18px;height:18px;color:#16a34a;"></i> Task &amp; Submission Counters',
                        description: 'See how many tasks are assigned, missing, or accomplished in each subject. Click any subject card to open its classroom stream!',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/schedule', 'schedule'),
                    popover: {
                        title: '<i data-lucide="calendar-days" style="width:18px;height:18px;color:#cf0707;"></i> Next Stop: Class Schedule',
                        description: 'Review your weekly timetable, class hours, and room assignments. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "My Schedule" to proceed',
                        targetUrl: '/student/schedule'
                    }
                }
            ];
        }

        if (pageKey === 'assignments-stream') {
            return [
                {
                    element: resolveTarget(['.classroom-hero']),
                    popover: {
                        title: '<i data-lucide="graduation-cap" style="width:18px;height:18px;color:#ffde1b;"></i> Subject Classroom Stream',
                        description: 'Welcome inside your subject classroom! View the course code, academic year, and your instructor\'s contact profile.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.filter-pills']),
                    popover: {
                        title: '<i data-lucide="filter" style="width:18px;height:18px;color:#2563eb;"></i> Term &amp; Task Type Filters',
                        description: 'Filter classroom posts by grading term (Term 1–3) or by type (Assignments, Activities, or Announcements).',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.student-task-item:first-child', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="upload-cloud" style="width:18px;height:18px;color:#16a34a;"></i> View Instructions &amp; Upload Work',
                        description: 'Click any posted task item to read full teacher instructions, download reference files, and upload your submission!',
                        side: 'top',
                        align: 'center'
                    }
                }
            ];
        }

        if (pageKey === 'schedule') {
            return [
                {
                    element: resolveTarget(['.schedule-summary-grid', '.schedule-header-wrap']),
                    popover: {
                        title: '<i data-lucide="bar-chart-2" style="width:18px;height:18px;color:#07095a;"></i> Weekly Schedule Summary',
                        description: 'At-a-glance metrics showing your total enrolled subjects, weekly class sessions, weekly instructional hours, and today\'s classes.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.schedule-controls-card', '.view-segmented-control']),
                    popover: {
                        title: '<i data-lucide="layout-grid" style="width:18px;height:18px;color:#2563eb;"></i> Timetable Grid vs. List View &amp; Print',
                        description: 'Toggle between the visual Weekly Timetable and Chronological List View, or click "Print Schedule" for a clean paper copy.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.timetable-wrapper', '.mobile-schedule-container', '.list-view-container', '.schedule-empty-card']),
                    popover: {
                        title: '<i data-lucide="calendar-days" style="width:18px;height:18px;color:#16a34a;"></i> Daily Class Blocks &amp; Room Assignments',
                        description: 'Each block displays the subject title, time slot, assigned instructor, and classroom venue.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/payments', null),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: Financial Record',
                        description: 'Inspect your tuition fee assessment, payment history, and installment schedule. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open your Financial Record',
                        targetUrl: '/student/payments'
                    }
                }
            ];
        }

        if (pageKey === 'payments') {
            return [
                {
                    element: resolveTarget(['.grid-responsive-3']),
                    popover: {
                        title: '<i data-lucide="pie-chart" style="width:18px;height:18px;color:#07095a;"></i> Tuition Summary Cards',
                        description: 'View your Total Assessed Fees, Total Amount Paid, and Remaining Balance at a glance.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.desktop-table-view', '.mobile-cards-view', '.dashboard-table-wrap']),
                    popover: {
                        title: '<i data-lucide="file-spreadsheet" style="width:18px;height:18px;color:#16a34a;"></i> Fee Breakdown &amp; Payment History',
                        description: 'Review your itemized fee structure, applied discounts, 10-month installment schedule, and official cashier receipt records.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/documents', null),
                    popover: {
                        title: '<i data-lucide="file-text" style="width:18px;height:18px;color:#0284c7;"></i> Next Stop: Document Requests',
                        description: 'Track official registrar document requests and pickup schedules. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Document Requests',
                        targetUrl: '/student/documents'
                    }
                }
            ];
        }

        if (pageKey === 'documents') {
            return [
                {
                    element: resolveTarget(['.doc-policy-alert', '.doc-page-heading']),
                    popover: {
                        title: '<i data-lucide="info" style="width:18px;height:18px;color:#0284c7;"></i> Official Document Request Policy',
                        description: 'Official credentials (Form 137, Good Moral, Certificate of Enrollment) are requested by your parent/guardian via the Parent Portal and tracked live right here.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.doc-status-card', '.timeline', '.request-history-card', '.doc-empty-state']),
                    popover: {
                        title: '<i data-lucide="git-commit" style="width:18px;height:18px;color:#16a34a;"></i> Real-Time Processing &amp; Claim Tracker',
                        description: 'Monitor each request from Pending Review to In Processing and Ready for Pickup, complete with confirmed Registrar claim dates.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/announcements', null),
                    popover: {
                        title: '<i data-lucide="megaphone" style="width:18px;height:18px;color:#cf0707;"></i> Next Stop: Campus Announcements',
                        description: 'Read official school bulletins, event notices, and advisories. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Announcements',
                        targetUrl: '/student/announcements'
                    }
                }
            ];
        }

        if (pageKey === 'announcements') {
            return [
                {
                    element: resolveTarget(['.announcement-card:first-child', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="megaphone" style="width:18px;height:18px;color:#ffde1b;"></i> Official Campus Announcements',
                        description: 'Stay informed with verified school bulletins, holiday advisories, and event schedules posted by CCA Administration.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('student/id-card', null),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#2563eb;"></i> Next Stop: Digital Student ID Card',
                        description: 'Inspect your interactive 3D Student ID Card. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to view your School ID Card',
                        targetUrl: '/student/id-card'
                    }
                }
            ];
        }
    }

    // =========================================================================
    // 2. PARENT PORTAL PER-PAGE TUTORIALS
    // =========================================================================
    if (role === 'parent') {
        if (pageKey === 'dashboard') {
            return [
                {
                    element: resolveTarget(['.parent-hero-banner', '.parent-hero-info', '.topbar-user']),
                    popover: {
                        title: '<i data-lucide="sparkles" style="width:18px;height:18px;color:#ffde1b;"></i> Welcome, CCA Parent / Guardian!',
                        description: 'Your centralized Parent Portal cockpit. Monitor your linked children, current academic year, and real-time school updates.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.child-selector-strip', '.parent-hero-meta-grid', '.parent-meta-pill']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#2563eb;"></i> Multi-Child Record Switcher',
                        description: 'Have more than one child enrolled at CCA? Switch between them with a single tap to inspect each child\'s grades, attendance, and billing.',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.portal-services-grid']),
                    popover: {
                        title: '<i data-lucide="layout-grid" style="width:18px;height:18px;color:#f59e0b;"></i> Parent Quick Services Grid',
                        description: 'Direct access to Academic Grades (SF9), Tuition & Billing, Document Requests, Teacher Direct Messages, Announcements, and Feedback.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.workspace-two-col', '.modern-panel-card']),
                    popover: {
                        title: '<i data-lucide="bar-chart-3" style="width:18px;height:18px;color:#16a34a;"></i> Academic Standing &amp; Billing Snapshot',
                        description: 'Compare your child\'s quarterly grade average alongside their tuition payment progress right on the dashboard.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#notification-bell-btn', '.topbar-notification', '.topbar-right']),
                    popover: {
                        title: '<i data-lucide="bell" style="width:18px;height:18px;color:#cf0707;"></i> Live Alerts &amp; Phone Push Notifications',
                        description: 'Receive instant tuition reminders, attendance updates, and school bulletins. Click the Bell icon to test!',
                        side: 'bottom',
                        align: 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Bell icon above to test live alerts',
                        targetUrl: null
                    }
                },
                {
                    element: resolveTarget(['#chatbot-toggle', '.chatbot-toggle', '#chatbot-wrapper']),
                    popover: {
                        title: '<i data-lucide="bot" style="width:18px;height:18px;color:#2563eb;"></i> CCA Academic Assistant AI',
                        description: 'Need instant guidance on enrollment schedules, handbook policies, or tuition dues? Tap the floating mascot anytime!',
                        side: isMobile ? 'top' : 'left',
                        align: isMobile ? 'center' : 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Chatbot mascot to test the assistant',
                        targetUrl: null,
                        isChatbot: true
                    }
                },
                {
                    element: resolveNavTarget('parent/payments', 'payments', ['.cca-service-card.card-payments']),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Tuition &amp; Billing Ledger',
                        description: 'Review your statement of account, installment schedule, and official Pupil\'s Accounting File. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Tuition & Billing" to open your ledger',
                        targetUrl: '/parent/payments'
                    }
                }
            ];
        }

        if (pageKey === 'payments') {
            return [
                {
                    element: resolveTarget(['.billing-header-card', '.billing-student-pill']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#07095a;"></i> Child Fee Switcher &amp; Accounting File',
                        description: 'Select which child\'s billing ledger to inspect and view their payment plan badge (Full Payment or 10-Month Installment).',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.billing-metrics-grid', '.billing-metric-card']),
                    popover: {
                        title: '<i data-lucide="pie-chart" style="width:18px;height:18px;color:#16a34a;"></i> Financial Balances at a Glance',
                        description: 'Inspect Total Assessed Fees, Total Amount Paid, and Outstanding Balance with real-time cashier reconciliation.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.billing-section-card', '.desktop-table-view', '.mobile-cards-view']),
                    popover: {
                        title: '<i data-lucide="file-spreadsheet" style="width:18px;height:18px;color:#07095a;"></i> Itemized Fee Breakdown &amp; OR Ledger',
                        description: 'Review every fee category, applied sibling/academic discounts, monthly installment tranches, and Official Receipt (OR) numbers.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/grades', 'grades'),
                    popover: {
                        title: '<i data-lucide="award" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: Child\'s SF9 Report Card',
                        description: 'Check your child\'s quarterly evaluation scores and DepEd SF9 report card. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Academic Grades" to proceed',
                        targetUrl: '/parent/grades'
                    }
                }
            ];
        }

        if (pageKey === 'accounting-file') {
            return [
                {
                    element: resolveTarget(['.accounting-meta-grid', '.accounting-header']),
                    popover: {
                        title: '<i data-lucide="file-text" style="width:18px;height:18px;color:#07095a;"></i> Official Pupil\'s Accounting Profile',
                        description: 'Displays your child\'s enrollment date, grade level, discount status, total assessment, and monthly tuition fee breakdown.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.accounting-table']),
                    popover: {
                        title: '<i data-lucide="table" style="width:18px;height:18px;color:#16a34a;"></i> Chronological OR Payment Ledger',
                        description: 'Official replica of the CCA Finance Office accounting card showing OR numbers, payment dates, Tuition/OSF/Other allocations, and running balances.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.no-print button', '.no-print']),
                    popover: {
                        title: '<i data-lucide="printer" style="width:18px;height:18px;color:#f59e0b;"></i> Print Official Accounting Sheet',
                        description: 'Click "Print Official Accounting File" anytime to generate a clean paper or PDF copy for your records.',
                        side: 'bottom',
                        align: 'end'
                    }
                }
            ];
        }

        if (pageKey === 'grades') {
            return [
                {
                    element: resolveTarget(['.no-print', '.child-selector-pill']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#07095a;"></i> Child &amp; School Year Selector',
                        description: 'Switch between your linked children and select any Academic Year to inspect their official DepEd Form 138 record.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.privacy-warning-banner', '#grade-card-shield-container']),
                    popover: {
                        title: '<i data-lucide="shield-check" style="width:18px;height:18px;color:#cf0707;"></i> Protected Official SF9 Report Card',
                        description: 'Protected by an anti-capture privacy shield. Review Term 1–3 grades, Final Ratings, General Average, and learner attendance.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/attendance', null),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Attendance Monitoring',
                        description: 'Monitor your child\'s daily homeroom roll-call and monthly attendance calendar. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Attendance Monitoring',
                        targetUrl: '/parent/attendance'
                    }
                }
            ];
        }

        if (pageKey === 'grades-locked') {
            return [
                {
                    element: resolveTarget(['.locked-card', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="lock" style="width:18px;height:18px;color:#f59e0b;"></i> Academic Report Card Paused',
                        description: 'Online report card viewing is temporarily paused when an account has an unsettled balance. Click "View Billing Statement" to review your ledger.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/attendance', null),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Attendance Monitoring',
                        description: 'Continue the tour to monitor your child\'s daily attendance!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Attendance Monitoring',
                        targetUrl: '/parent/attendance'
                    }
                }
            ];
        }

        if (pageKey === 'attendance') {
            return [
                {
                    element: resolveTarget(['.child-switcher-bar', '.att-heading']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#07095a;"></i> Child Attendance Switcher',
                        description: 'Select any of your enrolled children to view their real-time daily attendance and monthly roll-call logs.',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.today']),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Today\'s Roll-Call Status Banner',
                        description: 'Shows whether your child was marked Present, Late, Absent, or Excused today by their class advisor.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.stats']),
                    popover: {
                        title: '<i data-lucide="bar-chart-3" style="width:18px;height:18px;color:#2563eb;"></i> Cumulative Attendance KPIs',
                        description: 'Track total Present, Late, Absent, and Excused days alongside your child\'s overall attendance rate.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.main-grid', '.card-box']),
                    popover: {
                        title: '<i data-lucide="calendar" style="width:18px;height:18px;color:#f59e0b;"></i> Monthly Calendar &amp; Subject Roll-Call Log',
                        description: 'Browse month-by-month attendance dots and inspect subject-level attendance remarks.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/documents', null),
                    popover: {
                        title: '<i data-lucide="file-text" style="width:18px;height:18px;color:#0284c7;"></i> Next Stop: Document Requests',
                        description: 'Request official school certifications and schedule Registrar pickup appointments online. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Document Requests',
                        targetUrl: '/parent/documents'
                    }
                }
            ];
        }

        if (pageKey === 'documents') {
            return [
                {
                    element: resolveTarget(['.doc-form-card', 'form']),
                    popover: {
                        title: '<i data-lucide="file-plus-2" style="width:18px;height:18px;color:#07095a;"></i> Online Document Request Form',
                        description: 'Select the child, choose the required credential (e.g., Form 137, Good Moral, Certificate of Enrollment), set quantity, and state the purpose.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.schedule-grid', '.calendar-box']),
                    popover: {
                        title: '<i data-lucide="calendar-check" style="width:18px;height:18px;color:#2563eb;"></i> Claim Appointment Calendar &amp; Time Slots',
                        description: 'Pick an available working day (automatically accounting for processing turnaround and holidays) and choose your preferred pickup time window.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.doc-side', '.doc-status-card', '.request-history-card']),
                    popover: {
                        title: '<i data-lucide="git-commit" style="width:18px;height:18px;color:#16a34a;"></i> Live Status Timeline &amp; Request History',
                        description: 'Track your active request from Pending to Ready for Pickup, view Admin-confirmed claim dates, and review past requests.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/messages', 'messages'),
                    popover: {
                        title: '<i data-lucide="message-square" style="width:18px;height:18px;color:#8b5cf6;"></i> Next Stop: Faculty Direct Messages',
                        description: 'Communicate directly with your child\'s teachers and advisers. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Messages" to proceed',
                        targetUrl: '/parent/messages'
                    }
                }
            ];
        }

        if (pageKey === 'messages') {
            return [
                {
                    element: resolveTarget(['.intro']),
                    popover: {
                        title: '<i data-lucide="message-square" style="width:18px;height:18px;color:#07095a;"></i> Faculty Direct Messages Hub',
                        description: 'Private 1-on-1 messaging with your child\'s subject instructors and homeroom advisers. Toggle Do Not Disturb (DND) anytime.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.inbox', '.chat-contacts', '.contacts-list']),
                    popover: {
                        title: '<i data-lucide="contact" style="width:18px;height:18px;color:#2563eb;"></i> Teacher Directory &amp; Conversations',
                        description: 'Search or filter by child to select any assigned teacher and view unread message badges.',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.chat', '.chat-messages-container', '.chat-box']),
                    popover: {
                        title: '<i data-lucide="send" style="width:18px;height:18px;color:#16a34a;"></i> Real-Time Chat &amp; File Attachments',
                        description: 'Send messages, share supporting images or PDF documents, and view read receipts in real time.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/announcements', null),
                    popover: {
                        title: '<i data-lucide="megaphone" style="width:18px;height:18px;color:#cf0707;"></i> Next Stop: School Announcements',
                        description: 'Check official campus bulletins and event advisories. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Announcements',
                        targetUrl: '/parent/announcements'
                    }
                }
            ];
        }

        if (pageKey === 'announcements') {
            return [
                {
                    element: resolveTarget(['.announcement-card:first-child', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="megaphone" style="width:18px;height:18px;color:#ffde1b;"></i> School Announcements &amp; Bulletins',
                        description: 'Read official school-wide and parent-specific advisories, holiday notices, and academic schedules.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/feedback', null),
                    popover: {
                        title: '<i data-lucide="thumbs-up" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: Feedback &amp; Suggestions',
                        description: 'Share suggestions, compliments, or concerns directly with CCA Administration. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Feedback & Support',
                        targetUrl: '/parent/feedback'
                    }
                }
            ];
        }

        if (pageKey === 'feedback') {
            return [
                {
                    element: resolveTarget(['.feedback-header-card', '.btn-gold']),
                    popover: {
                        title: '<i data-lucide="message-square-plus" style="width:18px;height:18px;color:#ffde1b;"></i> Submit Feedback to Administration',
                        description: 'Click "Submit New Feedback" to send suggestions, inquiries, or concerns directly to the school administration.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.feedback-list', '.feedback-item-card', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="check-circle-2" style="width:18px;height:18px;color:#16a34a;"></i> Track Feedback Status &amp; Admin Replies',
                        description: 'Monitor your submitted feedback items and read official responses from the administration.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/profile', null),
                    popover: {
                        title: '<i data-lucide="user" style="width:18px;height:18px;color:#2563eb;"></i> Next Stop: Guardian Profile',
                        description: 'Review your guardian profile and linked student directory. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open My Profile',
                        targetUrl: '/parent/profile'
                    }
                }
            ];
        }

        if (pageKey === 'feedback-create') {
            return [
                {
                    element: resolveTarget(['.form-container-premium', 'form']),
                    popover: {
                        title: '<i data-lucide="edit-3" style="width:18px;height:18px;color:#07095a;"></i> Compose Feedback or Suggestion',
                        description: 'Choose a category, enter a clear subject line, and write your detailed feedback or suggestion for the school administration.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.btn-submit', '.form-actions-premium']),
                    popover: {
                        title: '<i data-lucide="send" style="width:18px;height:18px;color:#16a34a;"></i> Submit Directly to Admin',
                        description: 'Click "Submit Feedback" to transmit your message and track its review status.',
                        side: 'top',
                        align: 'end'
                    }
                }
            ];
        }

        if (pageKey === 'profile') {
            return [
                {
                    element: resolveTarget(['.profile-banner-card']),
                    popover: {
                        title: '<i data-lucide="user-check" style="width:18px;height:18px;color:#ffde1b;"></i> Guardian Profile &amp; Photo',
                        description: 'Update your profile photo and review your verified parent/guardian account credentials.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.profile-page-container']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#2563eb;"></i> Contact Details &amp; Linked Children',
                        description: 'Inspect your registered contact number, residential address, and quick links to each linked child\'s academic and billing records.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('parent/settings', null),
                    popover: {
                        title: '<i data-lucide="shield-check" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Account Settings &amp; 2FA',
                        description: 'Configure phone push notifications and biometric 2FA security. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Account Settings',
                        targetUrl: '/parent/settings'
                    }
                }
            ];
        }
    }

    // =========================================================================
    // 3. FACULTY / TEACHER PORTAL PER-PAGE TUTORIALS
    // =========================================================================
    if (role === 'teacher') {
        if (pageKey === 'dashboard') {
            return [
                {
                    element: resolveTarget(['.faculty-hero-banner', '.faculty-hero-content', '.topbar-user']),
                    popover: {
                        title: '<i data-lucide="sparkles" style="width:18px;height:18px;color:#ffde1b;"></i> Faculty Instructional Cockpit',
                        description: 'Your central instructional headquarters. Review your active teaching loads, academic year, and quick buttons for your Teaching Schedule and Faculty ID.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.faculty-metrics-grid']),
                    popover: {
                        title: '<i data-lucide="bar-chart-2" style="width:18px;height:18px;color:#2563eb;"></i> 4-Card Instructional KPIs',
                        description: 'Monitor Teaching Loads, Posted Classwork, Active Grading Quarter, and Unread Parent Inquiries at a glance.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.teaching-loads-panel', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="book-open" style="width:18px;height:18px;color:#16a34a;"></i> Assigned Teaching Loads &amp; Quick Actions',
                        description: 'Jump directly from any assigned subject card into its DepEd Gradebook or Classroom Task Stream.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#notification-bell-btn', '.topbar-notification', '.topbar-right']),
                    popover: {
                        title: '<i data-lucide="bell" style="width:18px;height:18px;color:#cf0707;"></i> Live Alerts &amp; Notifications',
                        description: 'Receive instant notifications for student submissions, parent inquiries, and registrar advisories. Click the bell to test!',
                        side: 'bottom',
                        align: 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Bell icon above to test live alerts',
                        targetUrl: null
                    }
                },
                {
                    element: resolveTarget(['#chatbot-toggle', '.chatbot-toggle', '#chatbot-wrapper']),
                    popover: {
                        title: '<i data-lucide="bot" style="width:18px;height:18px;color:#2563eb;"></i> CCA Academic Assistant AI',
                        description: 'Inquire about DepEd grading guidelines, transmutation rules, and campus procedures anytime with our AI Academic Assistant!',
                        side: isMobile ? 'top' : 'left',
                        align: isMobile ? 'center' : 'end'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click the Chatbot mascot to test the assistant',
                        targetUrl: null,
                        isChatbot: true
                    }
                },
                {
                    element: resolveNavTarget('teacher/grades', 'grades', ['.faculty-metric-card.grades']),
                    popover: {
                        title: '<i data-lucide="pen-tool" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: DepEd Gradebook &amp; SF9 Console',
                        description: 'Encode grades using the DepEd Class Record (WW, PT, QA) or direct SF9 Report Card spreadsheet. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Grade Encoding" to enter the console',
                        targetUrl: '/teacher/grades'
                    }
                }
            ];
        }

        if (pageKey === 'grades') {
            return [
                {
                    element: resolveTarget(['.console-header-card', '.view-mode-tabs', '#tabBtnGradebook']),
                    popover: {
                        title: '<i data-lucide="toggle-left" style="width:18px;height:18px;color:#2563eb;"></i> Dual Encoding Modes (Class Record &amp; SF9)',
                        description: 'Switch seamlessly between the Granular DepEd Term Gradebook (Written Works, Performance Tasks, Quarterly Exam) and the Consolidated SF9 Master Sheet!',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#assignmentSelector', '.toolbar-card', '.console-meta-bar']),
                    popover: {
                        title: '<i data-lucide="sliders" style="width:18px;height:18px;color:#07095a;"></i> Subject Load, Term &amp; Weight Controls',
                        description: 'Select your assigned grade/subject load, switch between Term 1, 2, and 3, configure DepEd weight presets, or import/export Excel sheets.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['#panelGradebook', '#panelSf9', '.unified-console-wrap table', '.gb-wrap']),
                    popover: {
                        title: '<i data-lucide="table" style="width:18px;height:18px;color:#16a34a;"></i> Auto-Transmuted Student Grade Grid',
                        description: 'Enter raw scores or direct quarterly ratings. The console automatically computes Weighted Scores and applies the DepEd Transmutation Table!',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/attendance', null),
                    popover: {
                        title: '<i data-lucide="calendar-check-2" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Daily Attendance Roll-Call',
                        description: 'Record daily class attendance in seconds. Click to continue the walkthrough!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Daily Attendance" to proceed',
                        targetUrl: '/teacher/attendance'
                    }
                }
            ];
        }

        if (pageKey === 'attendance') {
            return [
                {
                    element: resolveTarget(['.att-filter-card', 'form']),
                    popover: {
                        title: '<i data-lucide="filter" style="width:18px;height:18px;color:#07095a;"></i> Date, Grade &amp; Subject Load Selector',
                        description: 'Choose the attendance date, grade level, and subject load to pull up the enrolled student roster.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.att-stats-grid', '.roster-toolbar', '.roster-card']),
                    popover: {
                        title: '<i data-lucide="check-check" style="width:18px;height:18px;color:#16a34a;"></i> Rapid Roll-Call &amp; "Mark All Present"',
                        description: 'Use one-click status pills (Present, Late, Absent, Excused) or tap "Mark All Present" and save the entire class roll-call at once!',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/assignments', 'assignments'),
                    popover: {
                        title: '<i data-lucide="clipboard-list" style="width:18px;height:18px;color:#8b5cf6;"></i> Next Stop: My Teaching Classrooms',
                        description: 'Manage subject classrooms, post assignments, and grade student submissions. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "My Classes" to proceed',
                        targetUrl: '/teacher/assignments'
                    }
                }
            ];
        }

        if (pageKey === 'assignments') {
            return [
                {
                    element: resolveTarget(['.dashboard-toolbar']),
                    popover: {
                        title: '<i data-lucide="plus-circle" style="width:18px;height:18px;color:#07095a;"></i> Classroom Filter &amp; Create Classwork',
                        description: 'Filter your assigned classrooms by grade or subject, or click "+ Create Classwork" to post a new assignment, activity, or announcement.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.classroom-grid', '.classroom-card:first-child', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="book-open" style="width:18px;height:18px;color:#2563eb;"></i> Assigned Subject Classrooms',
                        description: 'Each card shows enrolled student counts and posted tasks. Click "Enter Classroom" to manage classwork and view the student roster.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/schedule', null),
                    popover: {
                        title: '<i data-lucide="calendar-days" style="width:18px;height:18px;color:#cf0707;"></i> Next Stop: Teaching Schedule',
                        description: 'Inspect your weekly faculty timetable and room assignments. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open your Teaching Schedule',
                        targetUrl: '/teacher/schedule'
                    }
                }
            ];
        }

        if (pageKey === 'assignments-stream') {
            return [
                {
                    element: resolveTarget(['.classroom-hero']),
                    popover: {
                        title: '<i data-lucide="graduation-cap" style="width:18px;height:18px;color:#ffde1b;"></i> Classroom Command Center',
                        description: 'Displays the subject title, course code, grade level, academic year, and total enrolled students.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.gc-tabs']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#2563eb;"></i> Classwork Stream vs. Registered Members',
                        description: 'Switch between "Classwork & Tasks" (to post and manage assignments) and "Registered Members" (to inspect the enrolled student roster).',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.assignment-filter-toolbar', '.people-section', '.portal-main']),
                    popover: {
                        title: '<i data-lucide="clipboard-check" style="width:18px;height:18px;color:#16a34a;"></i> Manage Tasks &amp; Review Submissions',
                        description: 'Use "+ Create" to post new classwork, filter by grading term, or click any task to mark student submissions and scores.',
                        side: 'top',
                        align: 'center'
                    }
                }
            ];
        }

        if (pageKey === 'assignments-form') {
            return [
                {
                    element: resolveTarget(['.type-selector-grid', '.form-card']),
                    popover: {
                        title: '<i data-lucide="layers" style="width:18px;height:18px;color:#07095a;"></i> Choose Classwork Type',
                        description: 'Select whether you are posting a graded Assignment, an in-class Activity, or a Subject Announcement.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.form-card', 'form']),
                    popover: {
                        title: '<i data-lucide="file-up" style="width:18px;height:18px;color:#16a34a;"></i> Target Class, Term, Due Date &amp; Attachment',
                        description: 'Assign the target subject load, grading term (Term 1–3), maximum points, deadline, and optional study guide attachment.',
                        side: 'top',
                        align: 'center'
                    }
                }
            ];
        }

        if (pageKey === 'assignments-submissions') {
            return [
                {
                    element: resolveTarget(['.assignment-header-card']),
                    popover: {
                        title: '<i data-lucide="bar-chart-3" style="width:18px;height:18px;color:#ffde1b;"></i> Classwork Turn-In Metrics',
                        description: 'Monitor how many students have accomplished, submitted, or are missing this requirement.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.roster-toolbar', '.roster-card']),
                    popover: {
                        title: '<i data-lucide="check-square" style="width:18px;height:18px;color:#16a34a;"></i> Download Submissions &amp; Record Scores',
                        description: 'Download uploaded student files, toggle completion status (Accomplished / Missing), and encode scores and feedback.',
                        side: 'top',
                        align: 'center'
                    }
                }
            ];
        }

        if (pageKey === 'schedule') {
            return [
                {
                    element: resolveTarget(['.schedule-summary-grid', '.schedule-header-wrap']),
                    popover: {
                        title: '<i data-lucide="calendar-days" style="width:18px;height:18px;color:#07095a;"></i> Faculty Teaching Load Summary',
                        description: 'Overview of your assigned subjects, weekly teaching sessions, total instructional hours, and classes scheduled for today.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.schedule-controls-card', '.view-segmented-control']),
                    popover: {
                        title: '<i data-lucide="layout-grid" style="width:18px;height:18px;color:#2563eb;"></i> Weekly Grid vs. List View &amp; Print',
                        description: 'Filter by School Year, switch between the visual Weekly Timetable and List View, or print your official faculty schedule.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.timetable-wrapper', '.mobile-schedule-container', '.list-view-container', '.schedule-empty-card']),
                    popover: {
                        title: '<i data-lucide="clock" style="width:18px;height:18px;color:#16a34a;"></i> Timetable Slots &amp; Room Venues',
                        description: 'Inspect your daily teaching blocks, grade levels, time slots, and designated rooms.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/messages', 'messages'),
                    popover: {
                        title: '<i data-lucide="message-square" style="width:18px;height:18px;color:#8b5cf6;"></i> Next Stop: Parent Communications',
                        description: 'Manage direct parent inquiries and consultation threads. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click "Messages" to proceed',
                        targetUrl: '/teacher/messages'
                    }
                }
            ];
        }

        if (pageKey === 'messages') {
            return [
                {
                    element: resolveTarget(['.intro']),
                    popover: {
                        title: '<i data-lucide="message-square" style="width:18px;height:18px;color:#07095a;"></i> Parent Direct Communications Hub',
                        description: 'Communicate directly with parents and guardians of students in your assigned classes. Includes Do Not Disturb (DND) and quiet-hours protection.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.inbox', '.chat-contacts']),
                    popover: {
                        title: '<i data-lucide="users" style="width:18px;height:18px;color:#2563eb;"></i> Parent &amp; Student Directory Filter',
                        description: 'Filter by grade level or search by student/parent name to start or resume a consultation thread.',
                        side: 'bottom',
                        align: 'start'
                    }
                },
                {
                    element: resolveTarget(['.chat', '.chat-messages-container']),
                    popover: {
                        title: '<i data-lucide="send" style="width:18px;height:18px;color:#16a34a;"></i> Real-Time Messaging &amp; Attachments',
                        description: 'Send updates, attach documents or images, and review full conversation history with read receipts.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/id-card', null),
                    popover: {
                        title: '<i data-lucide="credit-card" style="width:18px;height:18px;color:#f59e0b;"></i> Next Stop: Official Faculty ID Card',
                        description: 'Inspect your interactive 3D Faculty ID Card. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to view your Faculty ID Card',
                        targetUrl: '/teacher/id-card'
                    }
                }
            ];
        }

        if (pageKey === 'profile') {
            return [
                {
                    element: resolveTarget(['.profile-banner-card']),
                    popover: {
                        title: '<i data-lucide="user-check" style="width:18px;height:18px;color:#ffde1b;"></i> Faculty Profile &amp; Photo',
                        description: 'Update your faculty profile photo and verify your official employee badge and credentials.',
                        side: 'bottom',
                        align: 'center'
                    }
                },
                {
                    element: resolveTarget(['.profile-page-container']),
                    popover: {
                        title: '<i data-lucide="briefcase" style="width:18px;height:18px;color:#2563eb;"></i> Personal Details &amp; Assigned Loads',
                        description: 'Review your contact details, academic department, and summary of assigned teaching loads.',
                        side: 'top',
                        align: 'center'
                    }
                },
                {
                    element: resolveNavTarget('teacher/settings', null),
                    popover: {
                        title: '<i data-lucide="shield-check" style="width:18px;height:18px;color:#16a34a;"></i> Next Stop: Account Settings &amp; 2FA',
                        description: 'Configure phone push notifications and hardware biometric 2FA security. Click to continue!',
                        side: isMobile ? 'top' : 'right',
                        align: 'start'
                    },
                    data: {
                        isAction: true,
                        actionText: 'Click to open Account Settings',
                        targetUrl: '/teacher/settings'
                    }
                }
            ];
        }
    }

    // Default Fallback (guaranteed to match visible main container)
    return [
        {
            element: resolveTarget(['.portal-main', '.topbar-user', 'body']),
            popover: {
                title: '<i data-lucide="sparkles" style="width:18px;height:18px;color:#ffde1b;"></i> Portal Feature Walkthrough',
                description: 'Explore the key tools, shortcuts, and navigational tabs available on this page.',
                side: 'bottom',
                align: 'center'
            }
        }
    ];
}

/**
 * Main Tour Launch Function: Tutors functions on the current page with optional multi-page linking
 */
export function startPortalTour(force = false) {
    const rawRole = window.__CCA_AUTH__?.role || (document.body.className.match(/user-role-([a-z]+)/)?.[1] || '');
    const role = getNormalizedRole(rawRole);
    if (!role || role === 'admin' || role === 'guest') return;

    // Ensure mobile sheets/drawers are closed before measuring visible elements
    closeMobileOverlays();

    const pageKey = getCurrentPageKey();
    const storageKey = `cca_portal_tour_v1_${role}_${pageKey}`;

    if (!force && localStorage.getItem(storageKey)) {
        return;
    }

    // Dismiss first-time prompt if visible
    const prompt = document.getElementById('ccaTourWelcomePrompt');
    if (prompt) prompt.remove();

    const rawSteps = getPageTutorialSteps(role, pageKey);
    // Filter out steps whose target elements are not found in the DOM
    const activeSteps = rawSteps.filter(s => s.element !== null);

    if (activeSteps.length === 0) return;

    let activeClickHandler = null;
    let activeFloatingBadge = null;
    let activeHighlightElement = null;

    const roleDisplayNames = {
        student: 'Student Portal',
        parent: 'Parent Portal',
        teacher: 'Faculty Portal'
    };
    const roleLabel = roleDisplayNames[role] || 'Portal';

    function updateBadgePosition() {
        if (!activeFloatingBadge || !activeHighlightElement) return;
        const rect = activeHighlightElement.getBoundingClientRect();
        const isMobile = window.innerWidth < 1024;
        const badgeW = activeFloatingBadge.offsetWidth || 110;
        const badgeH = activeFloatingBadge.offsetHeight || 28;

        // 1. If element is near topbar (e.g. #notification-bell-btn, rect.top < 65):
        if (rect.top < 65) {
            const left = Math.max(10, rect.left - badgeW - 12);
            const top = rect.top + (rect.height - badgeH) / 2;
            activeFloatingBadge.style.top = `${Math.round(top)}px`;
            activeFloatingBadge.style.left = `${Math.round(left)}px`;
            return;
        }

        // 2. If element is floating chatbot mascot at bottom right:
        const isChatbot = activeHighlightElement.id === 'chatbot-toggle' ||
                          activeHighlightElement.classList.contains('chatbot-toggle') ||
                          Boolean(activeHighlightElement.closest('#chatbot-toggle, .chatbot-toggle')) ||
                          (rect.bottom > window.innerHeight - 120 && rect.right > window.innerWidth - 120);

        if (isChatbot) {
            if (isMobile) {
                const left = Math.max(10, rect.left - badgeW - 10);
                const top = rect.top + (rect.height - badgeH) / 2;
                activeFloatingBadge.style.top = `${Math.round(top)}px`;
                activeFloatingBadge.style.left = `${Math.round(left)}px`;
            } else {
                const left = Math.max(10, rect.left + (rect.width - badgeW) / 2);
                const top = Math.max(10, rect.top - badgeH - 12);
                activeFloatingBadge.style.top = `${Math.round(top)}px`;
                activeFloatingBadge.style.left = `${Math.round(left)}px`;
            }
            return;
        }

        // 3. If element is inside desktop sidebar (rect.left < 260 && !isMobile):
        if (rect.left < 260 && !isMobile) {
            const left = Math.max(10, rect.left + 16);
            const top = Math.max(8, rect.top - badgeH - 14);
            activeFloatingBadge.style.top = `${Math.round(top)}px`;
            activeFloatingBadge.style.left = `${Math.round(left)}px`;
            return;
        }

        // 4. If element is mobile bottom nav item (rect.top > window.innerHeight - 85):
        if (rect.top > window.innerHeight - 85) {
            const left = Math.max(10, Math.min(window.innerWidth - badgeW - 10, rect.left + (rect.width / 2) - (badgeW / 2)));
            const top = rect.top - badgeH - 14;
            activeFloatingBadge.style.top = `${Math.round(top)}px`;
            activeFloatingBadge.style.left = `${Math.round(left)}px`;
            return;
        }

        // 5. Default on-page card / element:
        const left = Math.max(10, Math.min(window.innerWidth - badgeW - 10, rect.right - badgeW - 14));
        const top = Math.max(8, rect.top - badgeH - 14);
        activeFloatingBadge.style.top = `${Math.round(top)}px`;
        activeFloatingBadge.style.left = `${Math.round(left)}px`;
    }

    const driverObj = driver({
        popoverClass: 'cca-tour-popover',
        showProgress: true,
        animate: true,
        overlayColor: 'rgba(7, 9, 90, 0.72)',
        stagePadding: 12,
        stageRadius: 14,
        allowClose: true,
        nextBtnText: 'Next →',
        prevBtnText: '← Back',
        doneBtnText: 'Finish Page Tour ✓',
        progressText: 'Step {{current}} of {{total}}',
        steps: activeSteps,
        onPopoverRender: (popoverDOM, { config, state, driver }) => {
            const index = state.activeIndex ?? 0;
            const step = config.steps[index];
            const isLast = (index === config.steps.length - 1);
            const hasNavTarget = Boolean(step?.data?.targetUrl);
            const isTourEnd = Boolean(step?.data?.isTourEnd) || (isLast && !hasNavTarget);

            // Inject CCA Branded Tour Header Pill at the top of the popover
            const existingHeader = popoverDOM.wrapper.querySelector('.cca-tour-header');
            if (existingHeader) existingHeader.remove();

            const headerEl = document.createElement('div');
            headerEl.className = 'cca-tour-header';
            headerEl.innerHTML = `
                <span class="cca-tour-badge">
                    <i data-lucide="compass" style="width:12px;height:12px;"></i>
                    e-CCA ${roleLabel}
                </span>
                <span class="cca-tour-step-pill">${index + 1} / ${config.steps.length}</span>
            `;
            popoverDOM.wrapper.insertBefore(headerEl, popoverDOM.wrapper.firstChild);

            // Insert dynamic Action Gate Banner if an interactive action is required
            const existingGate = popoverDOM.wrapper.querySelector('.cca-action-gate-banner');
            if (existingGate) existingGate.remove();

            if (step?.data?.actionText) {
                const gateEl = document.createElement('div');
                gateEl.className = 'cca-action-gate-banner';
                gateEl.innerHTML = `<span class="cca-action-gate-dot"></span> <span><b>Action:</b> ${step.data.actionText}</span>`;
                popoverDOM.description.appendChild(gateEl);
            }

            // Dynamically render Lucide icons inside popover
            if (window.lucide) {
                window.lucide.createIcons({ root: popoverDOM.wrapper });
            }

            // Adjust Next/Done button label & multi-page navigation behavior
            if (popoverDOM.nextButton) {
                if (isTourEnd) {
                    popoverDOM.nextButton.textContent = 'Finish Tour ✓';
                } else {
                    popoverDOM.nextButton.textContent = 'Next →';
                }

                popoverDOM.nextButton.onclick = (e) => {
                    if (isTourEnd && hasNavTarget) {
                        e.preventDefault();
                        e.stopPropagation();
                        localStorage.setItem(storageKey, 'completed');
                        localStorage.setItem(`cca_portal_tour_v1_${role}_dashboard`, 'completed');
                        sessionStorage.removeItem(MULTIPAGE_STORAGE_KEY);
                        driver.destroy();
                        window.location.href = step.data.targetUrl;
                    } else if (hasNavTarget) {
                        e.preventDefault();
                        e.stopPropagation();
                        localStorage.setItem(storageKey, 'completed');
                        sessionStorage.setItem(MULTIPAGE_STORAGE_KEY, JSON.stringify({
                            role: role,
                            active: true,
                            fromPage: pageKey
                        }));
                        window.location.href = step.data.targetUrl;
                    }
                };
            }
        },
        onHighlighted: (element, step, { driver }) => {
            if (!element) return;

            // Attach action-target and floating click cue badge for interactive steps
            if (step.data?.isAction) {
                element.classList.add('cca-action-target');

                if (activeFloatingBadge) activeFloatingBadge.remove();
                activeFloatingBadge = document.createElement('span');
                activeFloatingBadge.className = 'cca-click-here-badge';
                activeFloatingBadge.innerHTML = '👉 CLICK HERE';
                activeHighlightElement = element;

                document.body.appendChild(activeFloatingBadge);

                updateBadgePosition();
                requestAnimationFrame(updateBadgePosition);
                setTimeout(updateBadgePosition, 60);
                setTimeout(updateBadgePosition, 160);

                window.addEventListener('scroll', updateBadgePosition, { passive: true });
                window.addEventListener('resize', updateBadgePosition, { passive: true });

                activeClickHandler = (e) => {
                    if (step.data?.targetUrl) {
                        e.preventDefault();
                        e.stopPropagation();
                    }

                    // If this step targeted the chatbot mascot, open the chatbot window if not already active
                    if (step.data?.isChatbot) {
                        const chatbotWindow = document.getElementById('chatbot-window');
                        const chatbotBtn = document.getElementById('chatbot-toggle');
                        if (chatbotBtn && (!chatbotWindow || !chatbotWindow.classList.contains('active'))) {
                            chatbotBtn.click();
                        }
                    }

                    element.classList.add('cca-action-success-pulse');

                    const gate = document.querySelector('.cca-action-gate-banner');
                    if (gate) {
                        gate.className = 'cca-action-gate-banner completed';
                        gate.innerHTML = '<span class="cca-action-gate-dot"></span> <span>✓ <b>Action completed!</b> ' + (step.data?.targetUrl ? 'Opening page...' : 'Advancing...') + '</span>';
                    }

                    if (activeFloatingBadge) {
                        activeFloatingBadge.remove();
                        activeFloatingBadge = null;
                    }
                    activeHighlightElement = null;
                    window.removeEventListener('scroll', updateBadgePosition);
                    window.removeEventListener('resize', updateBadgePosition);

                    element.removeEventListener('click', activeClickHandler);
                    activeClickHandler = null;

                    // If navigating to another page, persist state and proceed to that page
                    if (step.data?.targetUrl) {
                        localStorage.setItem(storageKey, 'completed');
                        if (step.data?.isTourEnd) {
                            localStorage.setItem(`cca_portal_tour_v1_${role}_dashboard`, 'completed');
                            sessionStorage.removeItem(MULTIPAGE_STORAGE_KEY);
                        } else {
                            sessionStorage.setItem(MULTIPAGE_STORAGE_KEY, JSON.stringify({
                                role: role,
                                active: true,
                                fromPage: pageKey
                            }));
                        }

                        setTimeout(() => {
                            window.location.href = step.data.targetUrl;
                        }, 220);
                        return;
                    }

                    // Otherwise, advance locally
                    setTimeout(() => {
                        element.classList.remove('cca-action-target', 'cca-action-success-pulse');
                        driver.moveNext();
                    }, 400);
                };

                element.addEventListener('click', activeClickHandler);
            }
        },
        onDeselected: (element) => {
            if (element) {
                element.classList.remove('cca-action-target', 'cca-action-success-pulse');
                if (activeClickHandler) {
                    element.removeEventListener('click', activeClickHandler);
                    activeClickHandler = null;
                }
            }
            if (activeFloatingBadge) {
                activeFloatingBadge.remove();
                activeFloatingBadge = null;
            }
            activeHighlightElement = null;
            window.removeEventListener('scroll', updateBadgePosition);
            window.removeEventListener('resize', updateBadgePosition);
        },
        onDestroyStarted: () => {
            if (activeFloatingBadge) {
                activeFloatingBadge.remove();
                activeFloatingBadge = null;
            }
            activeHighlightElement = null;
            window.removeEventListener('scroll', updateBadgePosition);
            window.removeEventListener('resize', updateBadgePosition);
            localStorage.setItem(storageKey, 'completed');
            driverObj.destroy();
        }
    });

    driverObj.drive();
}

/**
 * Reset Tour & Restart from Scratch on current page
 */
export function resetPortalTour() {
    const rawRole = window.__CCA_AUTH__?.role || (document.body.className.match(/user-role-([a-z]+)/)?.[1] || '');
    const role = getNormalizedRole(rawRole);
    if (!role) return;

    const pageKey = getCurrentPageKey();
    localStorage.removeItem(`cca_portal_tour_v1_${role}_${pageKey}`);
    startPortalTour(true);
}

/**
 * Auto-Prompt for First Time Logins on Dashboard
 */
function checkFirstTimePrompt() {
    const rawRole = window.__CCA_AUTH__?.role || (document.body.className.match(/user-role-([a-z]+)/)?.[1] || '');
    const role = getNormalizedRole(rawRole);
    if (!role || role === 'admin' || role === 'guest') return;

    const pageKey = getCurrentPageKey();
    if (pageKey !== 'dashboard') return;

    const storageKey = `cca_portal_tour_v1_${role}_dashboard`;
    if (localStorage.getItem(storageKey)) return;

    setTimeout(() => {
        if (document.getElementById('ccaTourWelcomePrompt')) return;

        const prompt = document.createElement('div');
        prompt.id = 'ccaTourWelcomePrompt';
        prompt.className = 'cca-tour-welcome-prompt';
        prompt.innerHTML = `
            <h4><i data-lucide="sparkles" style="width:18px;height:18px;color:#ffde1b;"></i> New to the Portal?</h4>
            <p>Take an interactive walkthrough to explore your dashboard, grading tools, and portal navigation!</p>
            <div class="cca-tour-welcome-actions">
                <button type="button" class="cca-tour-start-btn" id="ccaBtnStartTour">
                    <i data-lucide="play" style="width:13px;height:13px;"></i> Start Interactive Tour
                </button>
                <button type="button" class="cca-tour-skip-btn" id="ccaBtnSkipTour">Skip for now</button>
            </div>
        `;
        document.body.appendChild(prompt);

        if (window.lucide) window.lucide.createIcons({ root: prompt });

        document.getElementById('ccaBtnStartTour')?.addEventListener('click', () => {
            prompt.remove();
            startPortalTour(true);
        });

        document.getElementById('ccaBtnSkipTour')?.addEventListener('click', () => {
            localStorage.setItem(storageKey, 'skipped');
            prompt.style.opacity = '0';
            prompt.style.transform = 'translateY(15px)';
            prompt.style.transition = 'all 0.3s ease';
            setTimeout(() => prompt.remove(), 300);
        });
    }, 1400);
}

// Global Window Exports
window.ccaStartPortalTour = startPortalTour;
window.ccaResetPortalTour = resetPortalTour;

// Self Initialization on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    // Bind Topbar Tour Launcher button
    const topbarTourBtn = document.getElementById('start-portal-tour-btn');
    if (topbarTourBtn) {
        topbarTourBtn.addEventListener('click', (e) => {
            e.preventDefault();
            startPortalTour(true);
        });
    }

    // Check if coming from a previous tour step via multi-page navigation
    const rawRole = window.__CCA_AUTH__?.role || (document.body.className.match(/user-role-([a-z]+)/)?.[1] || '');
    const role = getNormalizedRole(rawRole);
    if (role && role !== 'admin' && role !== 'guest') {
        const saved = JSON.parse(sessionStorage.getItem(MULTIPAGE_STORAGE_KEY) || 'null');
        if (saved && saved.active && getNormalizedRole(saved.role) === role) {
            sessionStorage.removeItem(MULTIPAGE_STORAGE_KEY);
            setTimeout(() => {
                startPortalTour(true);
            }, 350);
            return;
        }
    }

    // Otherwise, check first time prompt on dashboard
    checkFirstTimePrompt();
});
