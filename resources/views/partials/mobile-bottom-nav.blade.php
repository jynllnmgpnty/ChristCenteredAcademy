{{-- 
  e-CCA Website: Responsive Mobile & Tablet Bottom Navigation + "More" Sheet (Public Landing Pages)
  Adopts the exact same unified approach as Student, Parent, and Faculty portals.
--}}
@once
<style>
    /* Hidden on Desktop (≥ 1024px) */
    .cca-public-bnav,
    .cca-public-scrim,
    .cca-public-sheet {
        display: none;
    }

    /* Tablet & Mobile (≤ 1023px) */
    @media (max-width: 1023px) {
        /* Reserve bottom space so page content is never covered */
        body {
            padding-bottom: calc(74px + env(safe-area-inset-bottom, 0px)) !important;
        }

        /* Elevate Floating Chatbot & Explore Dock above bottom navigation: 68px + env + 14px */
        .chatbot-toggle {
            bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px) !important;
            right: 16px !important;
            z-index: 950 !important;
            transition: bottom 0.28s ease, transform 0.25s ease, opacity 0.2s ease, visibility 0.2s ease !important;
        }

        .chatbot-window {
            bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px + 64px) !important;
            right: 14px !important;
            width: calc(100vw - 28px) !important;
            z-index: 950 !important;
        }

        .cca-explore-launcher {
            bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px) !important;
            right: 84px !important;
            z-index: 950 !important;
            transition: bottom 0.28s ease, transform 0.25s ease, opacity 0.2s ease, visibility 0.2s ease !important;
        }

        .cca-side-dock {
            bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px + 52px) !important;
            z-index: 950 !important;
        }

        /* Hide floating widgets when sheet is open */
        body.public-sheet-open .chatbot-toggle,
        body.public-sheet-open .cca-explore-launcher,
        body.public-sheet-open .chatbot-window,
        body.public-sheet-open .cca-side-dock {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
            transform: scale(0.9) !important;
        }

        /* Fixed 5-column Bottom Navigation Bar (z-index: 900) */
        .cca-public-bnav {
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
            box-shadow: 0 -4px 20px rgba(7, 9, 90, 0.3) !important;
            z-index: 900 !important;
            user-select: none !important;
            -webkit-user-select: none !important;
        }

        .cca-public-tab {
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
            outline: none !important;
        }

        .cca-public-tab svg,
        .cca-public-tab i {
            width: 20px !important;
            height: 20px !important;
            stroke-width: 2.2 !important;
            flex-shrink: 0 !important;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        }

        .cca-public-tab span {
            line-height: 1 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            max-width: 100% !important;
        }

        .cca-public-tab:hover {
            color: #ffffff !important;
        }

        /* Active Tab indicator (Yellow top bar & yellow highlight) */
        .cca-public-tab.active {
            color: #ffde1b !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }

        .cca-public-tab.active::before {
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

        .cca-public-tab.active svg,
        .cca-public-tab.active i {
            transform: translateY(-1px) scale(1.08) !important;
        }

        .cca-public-tab:focus-visible {
            outline: 2px solid #ffde1b !important;
            outline-offset: -2px !important;
        }

        /* ==========================================================================
           SEMI-TRANSPARENT SCRIM / BACKDROP (z-index: 990)
           ========================================================================== */
        .cca-public-scrim {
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

        body.public-sheet-open .cca-public-scrim {
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        /* ==========================================================================
           SLIDE-UP "MORE" BOTTOM SHEET (z-index: 1000)
           ========================================================================== */
        .cca-public-sheet {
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

        body.public-sheet-open .cca-public-sheet {
            transform: translateY(0) !important;
            visibility: visible !important;
        }

        /* Grabber Handle */
        .cca-public-grabber {
            width: 44px !important;
            height: 4px !important;
            border-radius: 4px !important;
            background: rgba(255, 255, 255, 0.3) !important;
            margin: 0 auto 14px auto !important;
            cursor: pointer !important;
        }

        /* Sheet Top Header */
        .cca-public-sheet-header {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            margin-bottom: 14px !important;
            padding-bottom: 10px !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        .cca-public-sheet-title {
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

        .cca-public-sheet-title span.badge-cca {
            font-size: 0.68rem !important;
            padding: 2px 8px !important;
            border-radius: 999px !important;
            background: rgba(255, 222, 27, 0.2) !important;
            color: #ffde1b !important;
            border: 1px solid rgba(255, 222, 27, 0.4) !important;
            font-weight: 800 !important;
        }

        .cca-public-sheet-close {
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

        .cca-public-sheet-close:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            color: #ffde1b !important;
        }

        /* 3-Column Quick Services Grid inside Sheet */
        .cca-public-sheet-grid {
            display: grid !important;
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 10px !important;
            margin-bottom: 8px !important;
        }

        .cca-public-sheet-btn {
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

        .cca-public-sheet-btn svg,
        .cca-public-sheet-btn i {
            width: 22px !important;
            height: 22px !important;
            color: #ffde1b !important;
            stroke-width: 2.2 !important;
            flex-shrink: 0 !important;
            transition: transform 0.15s ease !important;
        }

        .cca-public-sheet-btn:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 222, 27, 0.4) !important;
            transform: translateY(-2px) !important;
            color: #ffffff !important;
        }

        .cca-public-sheet-btn:hover svg,
        .cca-public-sheet-btn:hover i {
            transform: scale(1.1) !important;
        }

        .cca-public-sheet-btn.danger {
            background: #cf0707 !important;
            border-color: #cf0707 !important;
            color: #ffffff !important;
        }

        .cca-public-sheet-btn.danger svg,
        .cca-public-sheet-btn.danger i {
            color: #ffffff !important;
        }

        .cca-public-sheet-btn.danger:hover {
            background: #e61919 !important;
            border-color: #e61919 !important;
        }

        .cca-public-sheet-btn:focus-visible {
            outline: 2px solid #ffde1b !important;
            outline-offset: 2px !important;
        }

        /* Prevent background scroll when sheet is open */
        body.public-sheet-open {
            overflow: hidden !important;
            touch-action: none !important;
        }
    }

    /* Small Phone adjustments (≤ 599px) */
    @media (max-width: 599px) {
        .cca-public-sheet-grid {
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 8px !important;
        }

        .cca-public-sheet-btn {
            min-height: 76px !important;
            padding: 10px 4px !important;
            font-size: 0.72rem !important;
            border-radius: 12px !important;
        }

        .cca-public-sheet-btn svg,
        .cca-public-sheet-btn i {
            width: 20px !important;
            height: 20px !important;
        }

        .cca-public-tab {
            font-size: 10px !important;
        }

        .cca-public-tab svg,
        .cca-public-tab i {
            width: 19px !important;
            height: 19px !important;
        }
    }

    /* Print suppression for public mobile bottom nav */
    @media print {
        .cca-public-bnav,
        .cca-public-scrim,
        .cca-public-sheet,
        .cca-mobile-bottom-nav {
            display: none !important;
            visibility: hidden !important;
        }
        body {
            padding-bottom: 0 !important;
        }
    }
</style>
@endonce

@php
    // Check if the current route belongs to "More" sheet items to activate the "More" button
    $isPublicMoreActive = request()->routeIs(['about', 'contact', 'calendar', 'handbook', 'student-handbook', 'terms', 'privacy', 'login*']);
    
    // Portal URL determination for logged-in users
    $portalUrl = route('home');
    if (Auth::check()) {
        if (Auth::user()->isAdmin()) {
            $portalUrl = route('admin.dashboard');
        } elseif (Auth::user()->isTeacher()) {
            $portalUrl = route('teacher.profile.index');
        } elseif (Auth::user()->isStudent()) {
            $portalUrl = route('student.dashboard');
        } elseif (Auth::user()->isParent()) {
            $portalUrl = route('parent.profile.index');
        }
    }
@endphp

{{-- =========================================================================
     FIXED BOTTOM NAVIGATION BAR (PUBLIC LANDING PAGES)
     ========================================================================= --}}
<nav class="cca-public-bnav" id="ccaMobileBottomNav" aria-label="Website Mobile Navigation">
    {{-- 1. Home --}}
    <a href="{{ route('home') }}" class="cca-public-tab {{ request()->routeIs('home') ? 'active' : '' }}" aria-label="Home">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
        <span>Home</span>
    </a>

    {{-- 2. Academics / Programs --}}
    <a href="{{ route('programs') }}" class="cca-public-tab {{ request()->routeIs('programs*') ? 'active' : '' }}" aria-label="Academics">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
        <span>Academics</span>
    </a>

    {{-- 3. Admissions --}}
    <a href="{{ route('admissions') }}" class="cca-public-tab {{ request()->routeIs('admissions*') ? 'active' : '' }}" aria-label="Admissions">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
        <span>Admissions</span>
    </a>

    {{-- 4. Updates / Announcements --}}
    <a href="{{ route('announcements') }}" class="cca-public-tab {{ request()->routeIs('announcements*') ? 'active' : '' }}" aria-label="Updates">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <span>Updates</span>
    </a>

    {{-- 5. "More" Button (Opens Slide-up Sheet) --}}
    <button type="button" class="cca-public-tab {{ $isPublicMoreActive ? 'active' : '' }}" id="ccaPublicMoreBtn" aria-haspopup="dialog" aria-expanded="false" aria-controls="ccaPublicSheet" aria-label="Open more links and services">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
        <span>More</span>
    </button>
</nav>

{{-- =========================================================================
     SEMI-TRANSPARENT SCRIM / BACKDROP (z-index: 990)
     ========================================================================= --}}
<div class="cca-public-scrim" id="ccaPublicScrim" aria-hidden="true" tabindex="-1"></div>

{{-- =========================================================================
     SLIDE-UP "MORE" BOTTOM SHEET DIALOG (z-index: 1000)
     ========================================================================= --}}
<div class="cca-public-sheet" id="ccaPublicSheet" role="dialog" aria-modal="true" aria-label="More Website Options" aria-hidden="true">
    {{-- Drag Grabber Handle --}}
    <div class="cca-public-grabber" id="ccaPublicGrabber" title="Swipe or tap to close"></div>

    {{-- Sheet Top Header --}}
    <div class="cca-public-sheet-header">
        <h3 class="cca-public-sheet-title">
            <span>Quick Links</span>
            <span class="badge-cca">CCA</span>
        </h3>
        <button type="button" class="cca-public-sheet-close" id="ccaPublicSheetClose" aria-label="Close more options menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>

    {{-- Grid of Secondary Links & Services --}}
    <div class="cca-public-sheet-grid">
        {{-- About Us --}}
        <a href="{{ route('about') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <span>About Us</span>
        </a>

        {{-- Contact Us --}}
        <a href="{{ route('contact') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <span>Contact Us</span>
        </a>

        {{-- School Calendar --}}
        <a href="{{ route('calendar') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>Calendar</span>
        </a>

        {{-- Student Handbook --}}
        <a href="{{ route('handbook') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            <span>Handbook</span>
        </a>

        {{-- Terms of Use --}}
        <a href="{{ route('terms') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span>Terms</span>
        </a>

        {{-- Privacy Notice --}}
        <a href="{{ route('privacy') }}" class="cca-public-sheet-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span>Privacy</span>
        </a>

        {{-- Portal Login / My Portal --}}
        @auth
            <a href="{{ $portalUrl }}" class="cca-public-sheet-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>My Portal</span>
            </a>

            {{-- Logout Button --}}
            <button type="button" class="cca-public-sheet-btn danger" id="ccaPublicLogoutBtn" aria-label="Log out of portal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Logout</span>
            </button>
        @else
            <a href="{{ route('login') }}" class="cca-public-sheet-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                <span>Portal Login</span>
            </a>
        @endauth
    </div>
</div>

@auth
    {{-- Hidden form for logout if not already present on page --}}
    @if(!View::hasSection('has_logout_form'))
        <form id="ccaPublicLogoutForm" method="POST" action="{{ route('logout') }}" style="display:none;">
            @csrf
        </form>
    @endif
@endauth

@once
<script>
    (function () {
        function initPublicBottomNav() {
            const moreBtn = document.getElementById('ccaPublicMoreBtn');
            const sheet = document.getElementById('ccaPublicSheet');
            const scrim = document.getElementById('ccaPublicScrim');
            const closeBtn = document.getElementById('ccaPublicSheetClose');
            const grabber = document.getElementById('ccaPublicGrabber');
            const logoutBtn = document.getElementById('ccaPublicLogoutBtn');
            const logoutForm = document.getElementById('ccaPublicLogoutForm');

            if (!moreBtn || !sheet || !scrim) return;
            if (moreBtn.dataset.publicNavBound === 'true') return;
            moreBtn.dataset.publicNavBound = 'true';

            function openSheet() {
                document.body.classList.add('public-sheet-open');
                sheet.setAttribute('aria-hidden', 'false');
                moreBtn.setAttribute('aria-expanded', 'true');
                if (closeBtn) {
                    setTimeout(() => closeBtn.focus(), 60);
                }
            }

            function closeSheet() {
                document.body.classList.remove('public-sheet-open');
                sheet.setAttribute('aria-hidden', 'true');
                moreBtn.setAttribute('aria-expanded', 'false');
            }

            function toggleSheet(e) {
                if (e) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
                if (document.body.classList.contains('public-sheet-open')) {
                    closeSheet();
                } else {
                    openSheet();
                }
            }

            moreBtn.addEventListener('click', toggleSheet);

            scrim.addEventListener('click', (e) => {
                e.preventDefault();
                closeSheet();
            });

            if (closeBtn) {
                closeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    closeSheet();
                });
            }

            if (grabber) {
                grabber.addEventListener('click', (e) => {
                    e.preventDefault();
                    closeSheet();
                });
            }

            sheet.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    closeSheet();
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && document.body.classList.contains('public-sheet-open')) {
                    closeSheet();
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024 && document.body.classList.contains('public-sheet-open')) {
                    closeSheet();
                }
            }, { passive: true });

            let isMobileLoggingOut = false;
            if (logoutBtn) {
                logoutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (isMobileLoggingOut) return;
                    closeSheet();
                    if (typeof window.ccaConfirmLogout === 'function') {
                        window.ccaConfirmLogout(logoutForm);
                    } else if (logoutForm) {
                        if (confirm('Are you sure you want to log out?')) {
                            isMobileLoggingOut = true;
                            logoutBtn.style.pointerEvents = 'none';
                            logoutForm.submit();
                        }
                    } else {
                        if (confirm('Are you sure you want to log out?')) {
                            isMobileLoggingOut = true;
                            logoutBtn.style.pointerEvents = 'none';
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
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPublicBottomNav);
        } else {
            initPublicBottomNav();
        }
    })();
</script>
@endonce
