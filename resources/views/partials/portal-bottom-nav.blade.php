{{-- 
  e-CCA Portal: Responsive Mobile & Tablet Bottom Navigation + "More" Sheet
  Tailored for Student, Parent, and Faculty (Teacher) Portals
--}}
@once
<style>
    /* ==========================================================================
       CCA PORTAL RESPONSIVE BOTTOM NAVIGATION & MORE SHEET STYLING
       Breakpoints: Desktop (≥ 1024px: Sidebar), Tablet & Mobile (< 1024px: Bottom Nav)
       ========================================================================== */

    /* Hidden by default on Desktop */
    .portal-bnav,
    .portal-scrim,
    .portal-sheet {
        display: none;
    }

    /* Tablet & Mobile (≤ 1023px) */
    @media (max-width: 1023px) {
        /* Bottom Navigation Bar (Fixed 68px + safe area) */
        .portal-bnav {
            display: grid !important;
            grid-template-columns: repeat(5, 1fr) !important;
            position: fixed !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            height: calc(68px + env(safe-area-inset-bottom, 0px)) !important;
            padding: 0 6px env(safe-area-inset-bottom, 0px) !important;
            background: #07095a !important;
            border-top: 1px solid rgba(255, 255, 255, 0.14) !important;
            box-shadow: 0 -4px 20px rgba(7, 9, 90, 0.25) !important;
            z-index: 900 !important;
            user-select: none !important;
            -webkit-user-select: none !important;
        }

        .portal-bnav-item {
            position: relative !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            min-height: 54px !important;
            margin: 6px 2px !important;
            padding: 4px 2px !important;
            border: 0 !important;
            border-radius: 12px !important;
            background: transparent !important;
            color: #aab3ee !important;
            text-decoration: none !important;
            font-family: 'Figtree', 'Outfit', system-ui, sans-serif !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            letter-spacing: 0.01em !important;
            cursor: pointer !important;
            transition: color 0.15s ease, background-color 0.15s ease !important;
            -webkit-tap-highlight-color: transparent !important;
        }

        .portal-bnav-item svg,
        .portal-bnav-item i {
            width: 20px !important;
            height: 20px !important;
            stroke-width: 2.2 !important;
            flex-shrink: 0 !important;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        }

        .portal-bnav-item span {
            line-height: 1 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            max-width: 100% !important;
        }

        .portal-bnav-item:hover {
            color: #ffffff !important;
        }

        /* Active Tab indicator (Yellow top bar & yellow highlight) */
        .portal-bnav-item.active {
            color: #ffde1b !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }

        .portal-bnav-item.active::before {
            content: "" !important;
            position: absolute !important;
            top: -6px !important;
            left: 50% !important;
            transform: translateX(-50%) !important;
            width: 28px !important;
            height: 4px !important;
            border-radius: 0 0 4px 4px !important;
            background: #ffde1b !important;
            box-shadow: 0 2px 6px rgba(255, 222, 27, 0.4) !important;
        }

        .portal-bnav-item.active svg,
        .portal-bnav-item.active i {
            transform: translateY(-1px) scale(1.08) !important;
        }

        .portal-bnav-item:focus-visible {
            outline: 2px solid #ffde1b !important;
            outline-offset: -2px !important;
        }

        .portal-bnav-badge {
            position: absolute !important;
            top: 4px !important;
            right: calc(50% - 19px) !important;
            background: #cf0707 !important;
            color: #ffffff !important;
            font-size: 9px !important;
            font-weight: 800 !important;
            min-width: 17px !important;
            height: 17px !important;
            line-height: 14px !important;
            border-radius: 999px !important;
            padding: 0 4px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35) !important;
            border: 1.5px solid #07095a !important;
            z-index: 10 !important;
            animation: bnavBadgePop 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        }

        @keyframes bnavBadgePop {
            0% { transform: scale(0.6); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* ==========================================================================
           DIMMED SCRIM / BACKDROP (z-index: 990)
           ========================================================================== */
        .portal-scrim {
            display: block !important;
            position: fixed !important;
            inset: 0 !important;
            z-index: 990 !important;
            background: rgba(5, 8, 30, 0.65) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
            opacity: 0 !important;
            pointer-events: none !important;
            transition: opacity 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        body.portal-sheet-open .portal-scrim {
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        /* ==========================================================================
           "MORE" SLIDE-UP BOTTOM SHEET (z-index: 1000)
           ========================================================================== */
        .portal-sheet {
            display: block !important;
            position: fixed !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            z-index: 1000 !important;
            background: linear-gradient(180deg, #0b1250 0%, #07095a 100%) !important;
            color: #ffffff !important;
            border-radius: 22px 22px 0 0 !important;
            border-top: 1px solid rgba(255, 222, 27, 0.3) !important;
            padding: 12px 18px calc(22px + env(safe-area-inset-bottom, 0px)) !important;
            transform: translateY(105%) !important;
            transition: transform 0.28s cubic-bezier(0.33, 1, 0.68, 1), visibility 0.28s ease !important;
            visibility: hidden !important;
            box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.55) !important;
            max-height: 82vh !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }

        body.portal-sheet-open .portal-sheet {
            transform: translateY(0) !important;
            visibility: visible !important;
        }

        /* Grabber Handle */
        .portal-sheet-grabber {
            width: 44px !important;
            height: 4px !important;
            border-radius: 4px !important;
            background: rgba(255, 255, 255, 0.3) !important;
            margin: 0 auto 14px auto !important;
            cursor: pointer !important;
        }

        /* Sheet Top Header */
        .portal-sheet-header {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            margin-bottom: 14px !important;
            padding-bottom: 10px !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        .portal-sheet-title {
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            font-family: 'Figtree', 'Outfit', sans-serif !important;
            font-size: 0.95rem !important;
            font-weight: 800 !important;
            color: #ffffff !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            margin: 0 !important;
        }

        .portal-sheet-title span.badge-role {
            font-size: 0.68rem !important;
            padding: 2px 8px !important;
            border-radius: 999px !important;
            background: rgba(255, 222, 27, 0.2) !important;
            color: #ffde1b !important;
            border: 1px solid rgba(255, 222, 27, 0.4) !important;
            font-weight: 800 !important;
        }

        .portal-sheet-close {
            width: 36px !important;
            height: 36px !important;
            border-radius: 10px !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            background: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            padding: 0 !important;
            transition: background 0.15s ease, color 0.15s ease !important;
        }

        .portal-sheet-close:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            color: #ffde1b !important;
        }

        /* 3-Column Service Grid inside Sheet */
        .portal-sheet-grid {
            display: grid !important;
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 10px !important;
            margin-bottom: 8px !important;
        }

        .portal-sheet-category {
            font-size: 0.72rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            color: #ffde1b !important;
            margin: 14px 2px 8px 2px !important;
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
        }

        .portal-sheet-category:first-of-type {
            margin-top: 2px !important;
        }

        .portal-sheet-category svg,
        .portal-sheet-category i {
            width: 13px !important;
            height: 13px !important;
            color: #ffde1b !important;
            stroke-width: 2.5 !important;
        }

        .portal-sheet-btn {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            padding: 12px 6px !important;
            min-height: 82px !important;
            border-radius: 14px !important;
            border: 1px solid rgba(255, 255, 255, 0.14) !important;
            background: rgba(255, 255, 255, 0.06) !important;
            color: #ffffff !important;
            text-decoration: none !important;
            font-family: 'Figtree', 'Outfit', sans-serif !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            text-align: center !important;
            line-height: 1.25 !important;
            cursor: pointer !important;
            transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease !important;
            -webkit-tap-highlight-color: transparent !important;
        }

        .portal-sheet-btn svg,
        .portal-sheet-btn i {
            width: 22px !important;
            height: 22px !important;
            color: #ffde1b !important;
            stroke-width: 2.2 !important;
            flex-shrink: 0 !important;
            transition: transform 0.15s ease !important;
        }

        .portal-sheet-btn:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 222, 27, 0.4) !important;
            transform: translateY(-2px) !important;
            color: #ffffff !important;
        }

        .portal-sheet-btn:hover svg,
        .portal-sheet-btn:hover i {
            transform: scale(1.1) !important;
        }

        .portal-sheet-btn.danger {
            background: #cf0707 !important;
            border-color: #cf0707 !important;
            color: #ffffff !important;
        }

        .portal-sheet-btn.danger svg,
        .portal-sheet-btn.danger i {
            color: #ffffff !important;
        }

        .portal-sheet-btn.danger:hover {
            background: #e61919 !important;
            border-color: #e61919 !important;
        }

        .portal-sheet-btn:focus-visible {
            outline: 2px solid #ffde1b !important;
            outline-offset: 2px !important;
        }

        /* Prevent background scroll when sheet is open */
        body.portal-sheet-open {
            overflow: hidden !important;
            touch-action: none !important;
        }
    }

    /* Small Phone adjustments (≤ 599px) */
    @media (max-width: 599px) {
        .portal-sheet-grid {
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 8px !important;
        }

        .portal-sheet-category {
            font-size: 0.68rem !important;
            margin: 12px 2px 6px 2px !important;
        }

        .portal-sheet-btn {
            min-height: 76px !important;
            padding: 10px 4px !important;
            font-size: 0.72rem !important;
            border-radius: 12px !important;
        }

        .portal-sheet-btn svg,
        .portal-sheet-btn i {
            width: 20px !important;
            height: 20px !important;
        }

        .portal-bnav-item {
            font-size: 10px !important;
        }

        .portal-bnav-item svg,
        .portal-bnav-item i {
            width: 19px !important;
            height: 19px !important;
        }
    }

    /* Print suppression */
    @media print {
        .portal-bnav,
        .portal-scrim,
        .portal-sheet {
            display: none !important;
            visibility: hidden !important;
        }
    }
</style>
@endonce

@php
    $user = Auth::user();
    $isAdmin = $user && $user->isAdmin();
    $isStudent = $user && $user->isStudent();
    $isParent = $user && $user->isParent();
    $isTeacher = $user && $user->isTeacher();

    // Determine role badge and active route status
    $roleName = $isAdmin ? ($user->admin_role_title ?? 'ADMIN') : ($isStudent ? 'STUDENT' : ($isParent ? 'PARENT' : ($isTeacher ? 'FACULTY' : 'PORTAL')));

    // Check if current route belongs to "More" sheet to highlight "More" button
    $isMoreActive = false;
    if ($isStudent) {
        $isMoreActive = request()->routeIs(['student.payments.*', 'student.documents.*', 'student.announcements.*', 'student.id-card', 'student.attendance.*', 'student.settings.*', 'notifications.*']);
    } elseif ($isParent) {
        $isMoreActive = request()->routeIs(['parent.documents.*', 'parent.announcements.*', 'parent.feedback.*', 'parent.profile.*', 'parent.attendance.*', 'parent.settings.*', 'notifications.*']);
    } elseif ($isTeacher) {
        $isMoreActive = request()->routeIs(['teacher.profile.*', 'teacher.id-card', 'teacher.schedule.*', 'teacher.attendance.*', 'teacher.settings.*', 'notifications.*']);
    } elseif ($isAdmin) {
        $adminTab1Active = request()->routeIs('admin.dashboard');
        $adminTab2Active = $user && (
            ($user->hasAdminPermission('students') && request()->routeIs(['admin.registration.*', 'admin.students.*', 'admin.parents.*'])) ||
            (!$user->hasAdminPermission('students') && $user->hasAdminPermission('academics') && request()->routeIs('admin.school-years.*')) ||
            (!$user->hasAdminPermission('students') && !$user->hasAdminPermission('academics') && $user->hasAdminPermission('staff') && request()->routeIs('admin.staff.*'))
        );
        $adminTab3Active = $user && (
            ($user->hasAdminPermission('finance') && request()->routeIs('admin.payments.*')) ||
            (!$user->hasAdminPermission('finance') && $user->hasAdminPermission('documents') && request()->routeIs('admin.documents.*')) ||
            (!$user->hasAdminPermission('finance') && !$user->hasAdminPermission('documents') && $user->hasAdminPermission('analytics') && request()->routeIs('admin.analytics.*'))
        );
        $adminTab4Active = $user && (
            ($user->hasAdminPermission('communication') && request()->routeIs('admin.announcements.*')) ||
            (!$user->hasAdminPermission('communication') && $user->hasAdminPermission('system') && request()->routeIs('admin.audit-trails.*')) ||
            (!$user->hasAdminPermission('communication') && !$user->hasAdminPermission('system') && request()->routeIs('notifications.*'))
        );
        $isMoreActive = !($adminTab1Active || $adminTab2Active || $adminTab3Active || $adminTab4Active);
    }
@endphp

{{-- =========================================================================
     FIXED BOTTOM NAVIGATION BAR (TABLET & MOBILE)
     ========================================================================= --}}
<nav class="portal-bnav" id="portalBnav" aria-label="Portal main navigation">
    @if($isStudent)
        {{-- STUDENT PORTAL TABS --}}
        <a href="{{ route('student.dashboard') }}" class="portal-bnav-item {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" aria-label="Dashboard Home">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
            <span>Home</span>
        </a>
        <a href="{{ route('student.grades.index') }}" class="portal-bnav-item {{ request()->routeIs('student.grades.*') ? 'active' : '' }}" aria-label="My Grades">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M9 13.5L7 21l5-2.5 5 2.5-2-7.5"/></svg>
            <span>Grades</span>
        </a>
        <a href="{{ route('student.schedule.index') }}" class="portal-bnav-item {{ request()->routeIs('student.schedule.*') ? 'active' : '' }}" aria-label="My Schedule">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>Schedule</span>
        </a>
        <a href="{{ route('student.assignments.index') }}" class="portal-bnav-item {{ request()->routeIs('student.assignments.*') ? 'active' : '' }}" aria-label="Assignments">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 12h6M9 16h6"/></svg>
            <span>Tasks</span>
        </a>

    @elseif($isParent)
        {{-- PARENT PORTAL TABS --}}
        <a href="{{ route('parent.dashboard') }}" class="portal-bnav-item {{ request()->routeIs('parent.dashboard') ? 'active' : '' }}" aria-label="Dashboard Home">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
            <span>Home</span>
        </a>
        <a href="{{ route('parent.grades.index') }}" class="portal-bnav-item {{ request()->routeIs('parent.grades.*') ? 'active' : '' }}" aria-label="Child Grades">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M9 13.5L7 21l5-2.5 5 2.5-2-7.5"/></svg>
            <span>Grades</span>
        </a>
        <a href="{{ route('parent.payments.index') }}" class="portal-bnav-item {{ request()->routeIs(['parent.payments.*', 'parent.billing.*', 'parent.children.accounting-file']) ? 'active' : '' }}" aria-label="Tuition & Payments">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            <span>Tuition</span>
        </a>
        @php
            $parentNavUnread = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
            $nowPht = \Carbon\Carbon::now('Asia/Manila');
            $isQuietHours = $nowPht->hour >= 18 || $nowPht->hour < 7;
            $userIsDnd = Auth::user()?->isDnd();
        @endphp
        <a href="{{ route('parent.messages.index') }}" class="portal-bnav-item {{ request()->routeIs('parent.messages.*') ? 'active' : '' }}" aria-label="Direct Messages">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span class="portal-bnav-dnd-dot" style="{{ $userIsDnd ? '' : 'display:none;' }} position: absolute; top: 5px; left: calc(50% - 19px); font-size: 10px; line-height: 1;" title="Do Not Disturb Active">🌙</span>
            @if($parentNavUnread > 0)
                <span class="portal-bnav-badge" id="portalBnavMsgBadge">{{ $parentNavUnread > 99 ? '99+' : $parentNavUnread }}</span>
            @elseif($isQuietHours)
                <span class="portal-bnav-quiet-badge" title="Faculty Quiet Hours (Off-Duty)" style="position: absolute; top: 4px; right: calc(50% - 24px); background: #1e293b; color: #ffde1b; font-size: 8px; font-weight: 800; border-radius: 999px; padding: 1px 4px; border: 1px solid rgba(255, 222, 27, 0.4); line-height: 12px;">6PM+</span>
            @else
                <span class="portal-bnav-badge" id="portalBnavMsgBadge" style="display:none;">0</span>
            @endif
            <span>Messages</span>
        </a>

    @elseif($isTeacher)
        {{-- FACULTY / TEACHER PORTAL TABS --}}
        <a href="{{ route('teacher.dashboard') }}" class="portal-bnav-item {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}" aria-label="Faculty Dashboard">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
            <span>Home</span>
        </a>
        <a href="{{ route('teacher.grades.index') }}" class="portal-bnav-item {{ request()->routeIs('teacher.grades.*') ? 'active' : '' }}" aria-label="Grade Encoding">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M9 13.5L7 21l5-2.5 5 2.5-2-7.5"/></svg>
            <span>Grades</span>
        </a>
        <a href="{{ route('teacher.assignments.index') }}" class="portal-bnav-item {{ request()->routeIs('teacher.assignments.*') ? 'active' : '' }}" aria-label="Classrooms & Tasks">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 12h6M9 16h6"/></svg>
            <span>Classes</span>
        </a>
        @php
            $teacherNavUnread = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
            $userIsDnd = Auth::user()?->isDnd();
        @endphp
        <a href="{{ route('teacher.messages.index') }}" class="portal-bnav-item {{ request()->routeIs('teacher.messages.*') ? 'active' : '' }}" aria-label="Parent Messages">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span class="portal-bnav-dnd-dot" style="{{ $userIsDnd ? '' : 'display:none;' }} position: absolute; top: 5px; left: calc(50% - 19px); font-size: 10px; line-height: 1;" title="Do Not Disturb Active">🌙</span>
            @if($teacherNavUnread > 0)
                <span class="portal-bnav-badge" id="portalBnavMsgBadge">{{ $teacherNavUnread > 99 ? '99+' : $teacherNavUnread }}</span>
            @else
                <span class="portal-bnav-badge" id="portalBnavMsgBadge" style="display:none;">0</span>
            @endif
            <span>Messages</span>
        </a>

    @elseif($isAdmin)
        {{-- ADMIN PORTAL TABS --}}
        {{-- Tab 1: Dashboard Home --}}
        <a href="{{ route('admin.dashboard') }}" class="portal-bnav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" aria-label="Admin Dashboard">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
            <span>Home</span>
        </a>

        {{-- Tab 2: Students & Parents / Registration Hub --}}
        @if($user && $user->hasAdminPermission('students'))
            <a href="{{ route('admin.registration.index') }}" class="portal-bnav-item {{ request()->routeIs(['admin.registration.*', 'admin.students.*', 'admin.parents.*']) ? 'active' : '' }}" aria-label="Registration Hub">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Registration</span>
            </a>
        @elseif($user && $user->hasAdminPermission('academics'))
            <a href="{{ route('admin.school-years.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.school-years.*') ? 'active' : '' }}" aria-label="Academic Management">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                <span>Academics</span>
            </a>
        @elseif($user && $user->hasAdminPermission('staff'))
            <a href="{{ route('admin.staff.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" aria-label="Faculty & Staff">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                <span>Staff</span>
            </a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="portal-bnav-item" aria-label="Directory">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                <span>Directory</span>
            </a>
        @endif

        {{-- Tab 3: Finance / Documents --}}
        @if($user && $user->hasAdminPermission('finance'))
            <a href="{{ route('admin.payments.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" aria-label="Payment Transactions">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <span>Finance</span>
            </a>
        @elseif($user && $user->hasAdminPermission('documents'))
            <a href="{{ route('admin.documents.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.documents.*') ? 'active' : '' }}" aria-label="Document Requests">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Documents</span>
            </a>
        @elseif($user && $user->hasAdminPermission('analytics'))
            <a href="{{ route('admin.analytics.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}" aria-label="Analytics">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Analytics</span>
            </a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="portal-bnav-item" aria-label="Finance">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <span>Finance</span>
            </a>
        @endif

        {{-- Tab 4: Announcements / Communication --}}
        @if($user && $user->hasAdminPermission('communication'))
            <a href="{{ route('admin.announcements.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}" aria-label="Announcements">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3l12 5V6L3 11zM7 15l1 5h3"/><path d="M19 9v6"/></svg>
                <span>Updates</span>
            </a>
        @elseif($user && $user->hasAdminPermission('system'))
            <a href="{{ route('admin.audit-trails.index') }}" class="portal-bnav-item {{ request()->routeIs('admin.audit-trails.*') ? 'active' : '' }}" aria-label="System Audit Trails">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Security</span>
            </a>
        @else
            <a href="{{ route('notifications.index') }}" class="portal-bnav-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Notifications">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Alerts</span>
            </a>
        @endif
    @endif

    {{-- TAB 5: "MORE" BUTTON (Opens Bottom Sheet) --}}
    <button type="button" class="portal-bnav-item {{ $isMoreActive ? 'active' : '' }}" id="portalMoreBtn" aria-haspopup="dialog" aria-expanded="false" aria-controls="portalSheet" aria-label="Open more services and options">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
        <span>More</span>
    </button>
</nav>

{{-- =========================================================================
     SEMI-TRANSPARENT SCRIM / BACKDROP (z-index: 990)
     ========================================================================= --}}
<div class="portal-scrim" id="portalScrim" aria-hidden="true" tabindex="-1"></div>

{{-- =========================================================================
     SLIDE-UP "MORE" BOTTOM SHEET DIALOG (z-index: 1000)
     ========================================================================= --}}
<div class="portal-sheet" id="portalSheet" role="dialog" aria-modal="true" aria-label="More Portal Options" aria-hidden="true">
    {{-- Drag Handle --}}
    <div class="portal-sheet-grabber" id="portalSheetGrabber" title="Swipe or tap to close"></div>

    {{-- Sheet Header --}}
    <div class="portal-sheet-header">
        <h3 class="portal-sheet-title">
            <span>Quick Services</span>
            <span class="badge-role">{{ $roleName }}</span>
        </h3>
        <button type="button" class="portal-sheet-close" id="portalSheetClose" aria-label="Close more options menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>

    {{-- Quick Setting Bar: Do Not Disturb (DND) for Faculty & Parents --}}
    @if($isTeacher || $isParent)
        <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); border-radius: 14px; padding: 10px 14px; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 16px;">🌙</span>
                <div>
                    <div style="font-size: 0.82rem; font-weight: 800; color: #ffffff;">Do Not Disturb (DND)</div>
                    <div style="font-size: 0.70rem; color: #aab3ee;">Mute incoming direct message phone alerts</div>
                </div>
            </div>
            <button type="button" id="mobileSheetDndBtn" class="portal-sheet-dnd-toggle" style="background: {{ Auth::user()?->isDnd() ? '#ffde1b' : 'rgba(255,255,255,0.14)' }}; color: {{ Auth::user()?->isDnd() ? '#07095a' : '#ffffff' }}; border: none; border-radius: 999px; padding: 5px 14px; font-size: 0.74rem; font-weight: 800; cursor: pointer; transition: all 0.2s ease;">
                {{ Auth::user()?->isDnd() ? 'ON' : 'OFF' }}
            </button>
        </div>
    @endif

    @if($isAdmin)
        {{-- =========================================================================
             ADMIN SERVICES (ORGANIZED CATEGORIZED GRIDS)
             ========================================================================= --}}
        @if($user && ($user->hasAdminPermission('students') || $user->hasAdminPermission('academics') || $user->hasAdminPermission('staff')))
            <div class="portal-sheet-category">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                <span>Academics & SIS</span>
            </div>
            <div class="portal-sheet-grid">
                @if($user->hasAdminPermission('students'))
                    <a href="{{ route('admin.students.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Students</span>
                    </a>
                    <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Parents &amp; Guardians</span>
                    </a>
                    <a href="{{ route('admin.registration.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        <span>Registration Hub</span>
                    </a>
                @endif
                @if($user->hasAdminPermission('staff'))
                    <a href="{{ route('admin.staff.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                        <span>Faculty & Staff</span>
                    </a>
                @endif
                @if($user->hasAdminPermission('academics'))
                    <a href="{{ route('admin.curriculum.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                        <span>Unified Curriculum</span>
                    </a>
                    <a href="{{ route('admin.schedules.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Schedules</span>
                    </a>
                    <a href="{{ route('admin.grade-levels.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                        <span>Grade Levels</span>
                    </a>
                    <a href="{{ route('admin.subjects.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        <span>Subjects</span>
                    </a>
                    <a href="{{ route('admin.assignments.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 12h6M9 16h6"/></svg>
                        <span>Teaching Loads</span>
                    </a>
                    <a href="{{ route('admin.rooms.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M13 4h3a2 2 0 0 1 2 2v14"/><path d="M2 20h3"/><path d="M13 20h9"/><path d="M10 12v.01"/><path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z"/></svg>
                        <span>Room Management</span>
                    </a>
                    <a href="{{ route('admin.report-cards.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                        <span>Report Cards</span>
                    </a>
                    <a href="{{ route('admin.school-years.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>School Years</span>
                    </a>
                @endif
            </div>
        @endif

        @if($user && $user->hasAdminPermission('finance'))
            <div class="portal-sheet-category">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <span>Finance & Billing</span>
            </div>
            <div class="portal-sheet-grid">
                <a href="{{ route('admin.payments.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>Payments</span>
                </a>
                <a href="{{ route('admin.billing.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="16" y1="14" x2="16" y2="18"/><path d="M16 10h.01M12 10h.01M8 10h.01M12 14h.01M8 14h.01M12 18h.01M8 18h.01"/></svg>
                    <span>Billing & Ledger</span>
                </a>
                <a href="{{ route('admin.billing.accounting-files') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h2M14 13h2M8 17h2M14 17h2"/></svg>
                    <span>Pupil Accounting Files</span>
                </a>
                <a href="{{ route('admin.fees.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
                    <span>Fee Structures</span>
                </a>
                <a href="{{ route('admin.discounts.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    <span>Discount Policies</span>
                </a>
                <a href="{{ route('admin.installment-policies.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M8 14h.01M12 14h.01M16 14h.01"/></svg>
                    <span>Installment Policies</span>
                </a>
            </div>
        @endif

        @if($user && $user->hasAdminPermission('documents'))
            <div class="portal-sheet-category">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Documents</span>
            </div>
            <div class="portal-sheet-grid">
                <a href="{{ route('admin.documents.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Document Requests</span>
                </a>
            </div>
        @endif

        @if($user && $user->hasAdminPermission('communication'))
            <div class="portal-sheet-category">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3l12 5V6L3 11zM7 15l1 5h3"/><path d="M19 9v6"/></svg>
                <span>Communication & CMS</span>
            </div>
            <div class="portal-sheet-grid">
                <a href="{{ route('admin.announcements.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3l12 5V6L3 11zM7 15l1 5h3"/><path d="M19 9v6"/></svg>
                    <span>Announcements</span>
                </a>
                <a href="{{ route('admin.calendar.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Calendar</span>
                </a>
                <a href="{{ route('admin.cms.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                    <span>CMS Editor</span>
                </a>
                <a href="{{ route('admin.feedback.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                    <span>User Feedback</span>
                </a>
                <a href="{{ route('admin.reminders.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/><line x1="12" y1="2" x2="12" y2="4"/></svg>
                    <span>Reminders</span>
                </a>
            </div>
        @endif

        @if($user && ($user->hasAdminPermission('analytics') || $user->hasAdminPermission('system') || $user->hasAdminPermission('data_export')))
            <div class="portal-sheet-category">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Oversight & Analytics</span>
            </div>
            <div class="portal-sheet-grid">
                @if($user->hasAdminPermission('analytics'))
                    <a href="{{ route('admin.analytics.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        <span>Analytics Dashboard</span>
                    </a>
                    <a href="{{ route('admin.analytics.enrollment-history') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                        <span>Enrollment History</span>
                    </a>
                    <a href="{{ route('admin.analytics.document-requests') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><circle cx="12" cy="14" r="2.5"/></svg>
                        <span>Document Analytics</span>
                    </a>
                @endif
                @if($user->hasAdminPermission('system'))
                    <a href="{{ route('admin.audit-trails.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Audit Trails</span>
                    </a>
                    <a href="{{ route('admin.chatbot.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8" y2="16"/><line x1="16" y1="16" x2="16" y2="16"/></svg>
                        <span>Chatbot Logs</span>
                    </a>
                @endif
                @if($user->hasAdminPermission('data_export') || $user->hasAdminPermission('system'))
                    <a href="{{ route('admin.data-export.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Data Export</span>
                    </a>
                @endif
                @if($user->hasAdminPermission('system'))
                    <a href="{{ route('admin.settings.index') }}" class="portal-sheet-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span>Settings</span>
                    </a>
                @endif
            </div>
        @endif

        <div class="portal-sheet-category">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span>Quick Access</span>
        </div>
        <div class="portal-sheet-grid">
            <a href="{{ route('notifications.index') }}" class="portal-sheet-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Notifications</span>
            </a>
            <a href="{{ route('home') }}" class="portal-sheet-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                <span>Website</span>
            </a>
            <button type="button" class="portal-sheet-btn danger" id="portalSheetLogoutBtn" aria-label="Log out of portal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Logout</span>
            </button>
        </div>

    @else
        {{-- Grid of Secondary Services for Student, Parent, Teacher --}}
        <div class="portal-sheet-grid">
            @if($isStudent)
                {{-- Student Secondary Services --}}
                <a href="{{ route('student.payments.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>Tuition & Ledger</span>
                </a>
                <a href="{{ route('student.documents.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Document Requests</span>
                </a>
                <a href="{{ route('student.announcements.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3l12 5V6L3 11zM7 15l1 5h3"/><path d="M19 9v6"/></svg>
                    <span>Announcements</span>
                </a>
                <a href="{{ route('student.id-card') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><line x1="15" y1="8" x2="17" y2="8"/><line x1="15" y1="12" x2="17" y2="12"/><path d="M7 16c0-1.5 1-2 2-2s2 .5 2 2"/></svg>
                    <span>School ID Card</span>
                </a>
                <a href="{{ route('student.attendance.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                    <span>My Attendance</span>
                </a>
                <a href="{{ route('home') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <span>School Website</span>
                </a>
                <button type="button" class="portal-sheet-btn" onclick="const s=document.getElementById('portalSheet');if(s){s.classList.remove('open');s.setAttribute('aria-hidden','true');}document.getElementById('portalScrim')?.classList.remove('open');document.getElementById('portalMoreBtn')?.setAttribute('aria-expanded','false');document.body.classList.remove('portal-sheet-open');if(window.ccaStartPortalTour){setTimeout(()=>window.ccaStartPortalTour(true),60);}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                    <span>Portal Tour</span>
                </button>
                <a href="{{ route('student.settings.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Settings & 2FA</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Notifications</span>
                </a>

            @elseif($isParent)
                {{-- Parent Secondary Services --}}
                <a href="{{ route('parent.documents.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Document Requests</span>
                </a>
                <a href="{{ route('parent.announcements.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v3l12 5V6L3 11zM7 15l1 5h3"/><path d="M19 9v6"/></svg>
                    <span>Announcements</span>
                </a>
                <a href="{{ route('parent.feedback.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                    <span>Feedback & Support</span>
                </a>
                <a href="{{ route('parent.profile.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>My Profile</span>
                </a>
                <a href="{{ route('parent.attendance.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                    <span>Attendance</span>
                </a>
                <a href="{{ route('home') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <span>School Website</span>
                </a>
                <button type="button" class="portal-sheet-btn" onclick="const s=document.getElementById('portalSheet');if(s){s.classList.remove('open');s.setAttribute('aria-hidden','true');}document.getElementById('portalScrim')?.classList.remove('open');document.getElementById('portalMoreBtn')?.setAttribute('aria-expanded','false');document.body.classList.remove('portal-sheet-open');if(window.ccaStartPortalTour){setTimeout(()=>window.ccaStartPortalTour(true),60);}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                    <span>Portal Tour</span>
                </button>
                <a href="{{ route('parent.settings.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Settings & 2FA</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Notifications</span>
                </a>

            @elseif($isTeacher)
                {{-- Faculty Secondary Services --}}
                <a href="{{ route('teacher.schedule.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Teaching Schedule</span>
                </a>
                <a href="{{ route('teacher.profile.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>My Profile</span>
                </a>
                <a href="{{ route('teacher.id-card') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><line x1="15" y1="8" x2="17" y2="8"/><line x1="15" y1="12" x2="17" y2="12"/><path d="M7 16c0-1.5 1-2 2-2s2 .5 2 2"/></svg>
                    <span>Faculty ID Card</span>
                </a>
                <a href="{{ route('teacher.attendance.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                    <span>Daily Attendance</span>
                </a>
                <a href="{{ route('home') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <span>School Website</span>
                </a>
                <button type="button" class="portal-sheet-btn" onclick="const s=document.getElementById('portalSheet');if(s){s.classList.remove('open');s.setAttribute('aria-hidden','true');}document.getElementById('portalScrim')?.classList.remove('open');document.getElementById('portalMoreBtn')?.setAttribute('aria-expanded','false');document.body.classList.remove('portal-sheet-open');if(window.ccaStartPortalTour){setTimeout(()=>window.ccaStartPortalTour(true),60);}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                    <span>Portal Tour</span>
                </button>
                <a href="{{ route('teacher.settings.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Settings & 2FA</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="portal-sheet-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Notifications</span>
                </a>
            @endif

            {{-- DANGER LOGOUT BUTTON (Triggers standard Laravel logout form) --}}
            <button type="button" class="portal-sheet-btn danger" id="portalSheetLogoutBtn" aria-label="Log out of portal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Logout</span>
            </button>
        </div>
    @endif
</div>

{{-- Self-contained Interactive Logic for Portal Bottom Nav & Sheet --}}
@once
<script>
    (function () {
        function initPortalBottomNav() {
            const moreBtn = document.getElementById('portalMoreBtn');
            const sheet = document.getElementById('portalSheet');
            const scrim = document.getElementById('portalScrim');
            const closeBtn = document.getElementById('portalSheetClose');
            const grabber = document.getElementById('portalSheetGrabber');
            const logoutBtn = document.getElementById('portalSheetLogoutBtn');
            const masterLogoutForm = document.getElementById('logout-form');

            if (!moreBtn || !sheet || !scrim) return;
            if (moreBtn.dataset.portalNavBound === 'true') return;
            moreBtn.dataset.portalNavBound = 'true';

            function openSheet() {
                document.body.classList.add('portal-sheet-open');
                sheet.setAttribute('aria-hidden', 'false');
                moreBtn.setAttribute('aria-expanded', 'true');
                if (closeBtn) {
                    setTimeout(() => closeBtn.focus(), 60);
                }
            }

            function closeSheet() {
                document.body.classList.remove('portal-sheet-open');
                sheet.setAttribute('aria-hidden', 'true');
                moreBtn.setAttribute('aria-expanded', 'false');
            }

            function toggleSheet(e) {
                if (e) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
                if (document.body.classList.contains('portal-sheet-open')) {
                    closeSheet();
                } else {
                    openSheet();
                }
            }

            // More button click
            moreBtn.addEventListener('click', toggleSheet);

            // Scrim tap closes sheet
            scrim.addEventListener('click', (e) => {
                e.preventDefault();
                closeSheet();
            });

            // Close button tap
            if (closeBtn) {
                closeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    closeSheet();
                });
            }

            // Grabber handle tap closes sheet
            if (grabber) {
                grabber.addEventListener('click', (e) => {
                    e.preventDefault();
                    closeSheet();
                });
            }

            // Close sheet on link click inside sheet
            sheet.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    closeSheet();
                });
            });

            // Escape key closes sheet
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && document.body.classList.contains('portal-sheet-open')) {
                    closeSheet();
                }
            });

            // Automatically close sheet if viewport expands to Desktop (>= 1024px)
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024 && document.body.classList.contains('portal-sheet-open')) {
                    closeSheet();
                }
            }, { passive: true });

            // Quick DND Toggle in More Sheet
            const mobileDndBtn = document.getElementById('mobileSheetDndBtn');
            if (mobileDndBtn) {
                mobileDndBtn.addEventListener('click', async () => {
                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch("{{ route('messages.settings.dnd') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            mobileDndBtn.textContent = data.dnd_enabled ? 'ON' : 'OFF';
                            mobileDndBtn.style.background = data.dnd_enabled ? '#ffde1b' : 'rgba(255,255,255,0.14)';
                            mobileDndBtn.style.color = data.dnd_enabled ? '#07095a' : '#ffffff';
                            document.querySelectorAll('.portal-bnav-dnd-dot').forEach(b => {
                                b.style.display = data.dnd_enabled ? 'inline-block' : 'none';
                            });
                        }
                    } catch (err) {
                        console.error('DND toggle failed', err);
                    }
                });
            }

            // Connect Sheet Logout Buttons to Confirmation Modal
            let isSheetLoggingOut = false;
            const sheetLogoutBtns = document.querySelectorAll('#portalSheetLogoutBtn, .portal-sheet-btn.danger');
            sheetLogoutBtns.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (isSheetLoggingOut) return;
                    closeSheet();
                    if (typeof window.ccaConfirmLogout === 'function') {
                        window.ccaConfirmLogout(masterLogoutForm);
                    } else if (masterLogoutForm) {
                        if (confirm('Are you sure you want to log out of your portal session?')) {
                            isSheetLoggingOut = true;
                            masterLogoutForm.submit();
                        }
                    } else {
                        if (confirm('Are you sure you want to log out of your portal session?')) {
                            isSheetLoggingOut = true;
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = "{{ route('logout') }}";
                            const csrf = document.createElement('input');
                            csrf.type = 'hidden';
                            csrf.name = '_token';
                            csrf.value = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            form.appendChild(csrf);
                            document.body.appendChild(form);
                            form.submit();
                        }
                    }
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPortalBottomNav);
        } else {
            initPortalBottomNav();
        }
    })();
</script>
@endonce
