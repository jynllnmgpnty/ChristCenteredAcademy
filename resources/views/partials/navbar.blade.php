{{-- CCA Navigation Bar & Mobile Drawer Component --}}
@once
<style>
    /* ==========================================================================
       CCA NAVBAR & DRAWER SCOPED STYLING
       Collision-proof Architecture: bottom nav (900) < floating (950) < header (1000) < overlay (1050) < drawer (1100) < close (1101)
       ========================================================================== */

    /* Accessible Screen Reader Only Utility */
    .sr-only {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border-width: 0 !important;
    }

    /* Fixed Header Base */
    .navbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: var(--navbar-height, 80px);
        background: #ffffff !important;
        z-index: 1000;
        border-bottom: 2px solid rgba(7, 9, 90, 0.08);
        box-shadow: 0 2px 14px rgba(7, 9, 90, 0.06);
        transition: box-shadow 0.25s ease, border-color 0.25s ease;
    }

    body.menu-open .navbar {
        z-index: 1100 !important;
    }

    body.chatbot-fullscreen-open .navbar {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    .navbar .container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        max-width: min(100% - 32px, 1440px) !important;
        margin: 0 auto;
        padding: 0 clamp(16px, 2.5vw, 36px) !important;
        height: 100%;
        gap: clamp(24px, 3.5vw, 64px);
    }

    /* Brand */
    .navbar-brand {
        display: flex;
        align-items: center;
        gap: clamp(8px, 1vw, 12px);
        text-decoration: none;
        flex-shrink: 0;
        z-index: 1001;
        transition: opacity 0.2s ease, transform 0.2s ease;
        margin-right: clamp(24px, 3.5vw, 56px);
    }

    .navbar-brand:hover {
        transform: translateY(-1px);
    }

    .navbar-brand img {
        width: clamp(44px, 3.8vw, 54px);
        height: clamp(44px, 3.8vw, 54px);
        border-radius: 0;
        border: none;
        box-shadow: none;
        object-fit: contain;
        background: transparent;
        flex-shrink: 0;
    }

    .navbar-brand .brand-divider {
        width: 1.5px;
        height: 28px;
        background: #07095a;
        opacity: 0.85;
        border-radius: 1px;
        flex-shrink: 0;
    }

    .navbar-brand .brand-text {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        overflow: hidden;
    }

    .navbar-brand .brand-main {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.88rem, 1.05vw, 1.05rem);
        font-weight: 900;
        line-height: 1.15;
        text-transform: uppercase;
        letter-spacing: -0.01em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .navbar-brand .brand-sub {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.72rem, 0.82vw, 0.85rem);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Desktop Navigation Links */
    .nav-links {
        display: flex;
        align-items: center;
        gap: clamp(10px, 1.25vw, 20px);
        margin-left: auto;
    }

    .nav-links a {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.82rem, 0.88vw, 0.95rem);
        font-weight: 800;
        padding: 8px clamp(4px, 0.5vw, 8px);
        text-decoration: none;
        transition: color 0.2s ease;
        position: relative;
        white-space: nowrap;
    }

    .nav-links a::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 3px;
        background: #ffde1b;
        border-radius: 3px;
        transition: width 0.25s ease;
    }

    .nav-links a:hover,
    .nav-links a.active {
        color: #cf0707;
    }

    .nav-links a:hover::after,
    .nav-links a.active::after {
        width: 100%;
    }

    /* Hidden Drawer Elements on Desktop */
    .nav-drawer-header,
    .nav-backdrop {
        display: none;
    }

    /* Hamburger Toggle Button (Hidden on Desktop) */
    .nav-toggle {
        display: none;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 5px;
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        padding: 8px;
        border-radius: 10px;
        background: transparent;
        border: none;
        cursor: pointer;
        z-index: 1005 !important;
        margin-left: auto;
        flex-shrink: 0;
        transition: background 0.2s ease;
        outline: none;
    }

    .nav-toggle:hover {
        background: rgba(20, 58, 145, 0.08);
    }

    .nav-toggle:focus-visible {
        outline: 2px solid #143a91;
        outline-offset: 2px;
    }

    .nav-toggle span {
        width: 25px;
        height: 3px;
        background: #0f1233 !important;
        border-radius: 2px;
        transition: transform 0.25s ease, opacity 0.2s ease, background-color 0.2s ease;
        display: block;
        pointer-events: none !important;
    }

    /* ==========================================================================
       LAPTOP & COMPACT DESKTOP VIEWPORTS (1024px – 1280px)
       Prevents crowding between brand text and navlinks on mid-size laptop screens
       ========================================================================== */
    @media (min-width: 1024px) and (max-width: 1280px) {
        .navbar .container {
            padding: 0 16px;
            gap: 20px;
        }

        .navbar-brand {
            gap: 8px;
        }

        .navbar-brand img {
            width: 44px;
            height: 44px;
        }

        .navbar-brand .brand-main {
            font-size: 0.88rem;
        }

        .navbar-brand .brand-sub {
            font-size: 0.72rem;
        }

        .nav-links {
            gap: 10px;
        }

        .nav-links a {
            font-size: 0.82rem;
            padding: 6px 3px;
        }

        .nav-links .btn-navy {
            padding: 6px 14px !important;
            font-size: 0.82rem !important;
            min-height: 36px !important;
        }
    }

    /* ==========================================================================
       TABLET & MOBILE BREAKPOINTS (≤ 1023px)
       Unified with Student, Parent, and Faculty portals:
       Hamburger button is removed, replaced by modern Bottom Navigation + More Sheet.
       ========================================================================== */
    @media (max-width: 1023px) {
        :root {
            --navbar-height: 68px;
        }

        .navbar .container {
            padding: 0 16px;
            gap: 12px;
            justify-content: flex-start;
        }

        .navbar-brand {
            flex: 1 1 auto;
            min-width: 0;
            max-width: 100% !important;
            gap: 10px;
        }

        .navbar-brand img {
            width: 44px;
            height: 44px;
        }

        .navbar-brand .brand-main {
            font-size: 0.95rem;
        }

        .navbar-brand .brand-sub {
            font-size: 0.72rem;
        }

        /* REMOVE / HIDE HAMBURGER BUTTON & TOP DRAWER ON MOBILE AND TABLET */
        .nav-toggle,
        .nav-links,
        .nav-backdrop,
        .nav-drawer-header {
            display: none !important;
        }

        /* Lock Body Scroll when Drawer is Open */
        body.menu-open {
            overflow: hidden !important;
            touch-action: none !important;
        }

        /* Hide Brand Text, Bottom Nav, and Floating Buttons when Drawer is Open */
        body.menu-open .navbar-brand {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
        }

        body.menu-open .cca-mobile-bottom-nav,
        body.menu-open .chatbot-toggle,
        body.menu-open .cca-explore-launcher,
        body.menu-open .chatbot-window,
        body.menu-open .cca-side-dock {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
            transform: scale(0.9) !important;
        }

        /* 1. Semi-transparent Dimmed Backdrop (z-index: 1050) */
        .nav-backdrop {
            display: block !important;
            position: fixed !important;
            inset: 0 !important;
            background: rgba(7, 9, 90, 0.65) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
            z-index: 1050 !important;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.28s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.28s ease !important;
        }

        body.menu-open .nav-backdrop,
        .nav-backdrop.active {
            opacity: 1 !important;
            visibility: visible !important;
            pointer-events: auto !important;
        }

        /* 2. Mobile Drawer Panel (z-index: 1100) */
        .nav-links {
            position: fixed !important;
            top: 0 !important;
            right: -100% !important;
            width: min(80vw, 320px) !important;
            height: 100vh !important;
            height: 100dvh !important;
            background: #07095a !important;
            z-index: 1100 !important;
            flex-direction: column !important;
            padding: 16px 18px calc(24px + env(safe-area-inset-bottom, 0px)) !important;
            transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.3s ease !important;
            box-shadow: -10px 0 35px rgba(0, 0, 0, 0.5) !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch !important;
            gap: 0 !important;
            align-items: stretch !important;
            visibility: hidden !important;
            pointer-events: none !important;
        }

        .nav-links.active {
            right: 0 !important;
            visibility: visible !important;
            pointer-events: auto !important;
        }

        /* Drawer Top Header */
        .nav-drawer-header {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 10px !important;
            padding-bottom: 14px !important;
            margin-bottom: 12px !important;
            border-bottom: 1px solid rgba(255, 222, 27, 0.25) !important;
        }

        .nav-drawer-brand {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            min-width: 0 !important;
        }

        .nav-drawer-brand img {
            width: 38px !important;
            height: 38px !important;
            border-radius: 50% !important;
            border: 2px solid #ffde1b !important;
            background: #ffffff !important;
            object-fit: contain !important;
            flex-shrink: 0 !important;
        }

        .nav-drawer-title {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
        }

        .nav-drawer-title .drawer-school {
            color: #ffffff !important;
            font-family: 'Outfit', sans-serif !important;
            font-size: 0.84rem !important;
            font-weight: 800 !important;
            line-height: 1.15 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.01em !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        .nav-drawer-title .drawer-sub {
            color: #ffde1b !important; /* Crisp CCA yellow, highly readable on deep navy */
            font-family: 'Outfit', sans-serif !important;
            font-size: 0.68rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.02em !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        /* 3. 44x44px White Translucent Close Button (z-index: 1101) */
        .nav-drawer-close {
            width: 44px !important;
            height: 44px !important;
            min-width: 44px !important;
            min-height: 44px !important;
            border-radius: 12px !important;
            background: rgba(255, 255, 255, 0.14) !important;
            border: 1px solid rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            padding: 0 !important;
            transition: background 0.2s ease, transform 0.2s ease, color 0.2s ease !important;
            flex-shrink: 0 !important;
            z-index: 1101 !important;
            outline: none !important;
        }

        .nav-drawer-close:hover {
            background: rgba(255, 255, 255, 0.24) !important;
            color: #ffde1b !important;
            transform: scale(1.05) !important;
        }

        .nav-drawer-close:focus-visible {
            outline: 2px solid #ffde1b !important;
            outline-offset: 2px !important;
        }

        /* Links inside Drawer */
        .nav-links a {
            font-size: 0.95rem !important;
            padding: 12px 10px !important;
            width: 100% !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: rgba(255, 255, 255, 0.9) !important;
            border-radius: 6px !important;
            transition: all 0.2s ease !important;
        }

        .nav-links a::after {
            display: none !important;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #ffde1b !important;
            background: rgba(255, 255, 255, 0.06) !important;
            padding-left: 14px !important;
        }

        .nav-links .btn {
            margin-top: 14px !important;
            text-align: center !important;
            justify-content: center !important;
            width: 100% !important;
        }
    }

    /* Small Mobile Phones (≤ 576px) */
    @media (max-width: 576px) {
        :root {
            --navbar-height: 64px;
        }

        .navbar .container {
            padding: 0 12px;
            gap: 8px;
        }

        .navbar-brand {
            gap: 8px;
            max-width: calc(100% - 48px);
        }

        .navbar-brand img {
            width: 38px;
            height: 38px;
        }

        .navbar-brand .brand-main {
            font-size: 0.82rem;
            line-height: 1.15;
        }

        .navbar-brand .brand-sub {
            font-size: 0.62rem;
        }

        .nav-toggle {
            display: none !important;
        }
    }

    /* Ultra-small Phones (≤ 360px) */
    @media (max-width: 360px) {
        .navbar .container {
            padding: 0 8px;
            gap: 6px;
        }

        .navbar-brand {
            gap: 6px;
            max-width: 100%;
        }

        .navbar-brand img {
            width: 32px;
            height: 32px;
        }

        .navbar-brand .brand-main {
            font-size: 0.74rem;
        }

        .navbar-brand .brand-sub {
            font-size: 0.56rem;
        }

        .nav-toggle {
            display: none !important;
        }
    }
</style>
@endonce

<nav class="navbar" id="main-navbar">
    <div class="container">
        <!-- Brand -->
        <a href="{{ route('home') }}" class="navbar-brand">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo">
            <span class="brand-divider" aria-hidden="true"></span>
            <span class="brand-text">
                <span class="brand-main">CHRIST CENTERED ACADEMY</span>
                <span class="brand-sub">OF LIPA CITY INC.</span>
            </span>
        </a>

        <!-- Mobile Drawer Navigation (z-index: 1100) -->
        <div class="nav-links" id="nav-links" role="dialog" aria-modal="true" aria-label="Site Navigation" aria-hidden="true">
            <div class="nav-drawer-header">
                <div class="nav-drawer-brand">
                    <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo">
                    <div class="nav-drawer-title">
                        <span class="drawer-school">Christ Centered Academy</span>
                        <span class="drawer-sub">of Lipa City Inc.</span>
                        <h2 class="sr-only">Navigation Menu</h2>
                    </div>
                </div>
                <!-- 44x44px White Translucent Close Button -->
                <button type="button" class="nav-drawer-close" id="nav-drawer-close" aria-label="Close navigation menu">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About Us</a>
            <a href="{{ route('programs') }}" class="{{ request()->routeIs('programs') ? 'active' : '' }}">Academics</a>
            <a href="{{ route('admissions') }}" class="{{ request()->routeIs('admissions') ? 'active' : '' }}">Admissions</a>
            <a href="{{ route('announcements') }}" class="{{ request()->routeIs('announcements') ? 'active' : '' }}">Announcements</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact Us</a>
            
            @auth
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-navy btn-sm">Portal</a>
                @elseif(Auth::user()->isTeacher())
                    <a href="{{ route('teacher.profile.index') }}" class="btn btn-navy btn-sm">Portal</a>
                @elseif(Auth::user()->isStudent())
                    <a href="{{ route('student.dashboard') }}" class="btn btn-navy btn-sm">Portal</a>
                @elseif(Auth::user()->isParent())
                    <a href="{{ route('parent.profile.index') }}" class="btn btn-navy btn-sm">Portal</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" style="display: block; margin-top: 10px;" id="navbar-logout-form">
                    @csrf
                    <button type="button" class="btn btn-logout btn-sm" id="navbar-logout-btn" style="width: 100%;">
                        <i data-lucide="log-out" style="width:14px;height:14px;"></i> Logout
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-navy btn-sm">Login</a>
            @endauth
        </div>

        <!-- Accessible Hamburger Button -->
        <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Open main menu" aria-expanded="false" aria-controls="nav-links">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>

    <!-- Semi-transparent Dimmed Backdrop Overlay (z-index: 1050) -->
    <div class="nav-backdrop" id="nav-backdrop" aria-hidden="true" tabindex="-1"></div>
</nav>

@once
<script>
    (function() {
        function initCcaDrawer() {
            const toggle = document.getElementById('nav-toggle');
            const navLinks = document.getElementById('nav-links');
            const backdrop = document.getElementById('nav-backdrop');
            const closeBtn = document.getElementById('nav-drawer-close');

            if (!toggle || !navLinks) return;
            if (toggle.dataset.drawerBound === 'true') return;
            toggle.dataset.drawerBound = 'true';

            function openMenu() {
                toggle.classList.add('active');
                toggle.setAttribute('aria-expanded', 'true');
                navLinks.classList.add('active');
                navLinks.setAttribute('aria-hidden', 'false');
                if (backdrop) {
                    backdrop.classList.add('active');
                    backdrop.setAttribute('aria-hidden', 'false');
                }
                document.body.classList.add('menu-open', 'nav-drawer-open');

                if (closeBtn) {
                    setTimeout(() => closeBtn.focus(), 60);
                }
            }

            function closeMenu() {
                toggle.classList.remove('active');
                toggle.setAttribute('aria-expanded', 'false');
                navLinks.classList.remove('active');
                navLinks.setAttribute('aria-hidden', 'true');
                if (backdrop) {
                    backdrop.classList.remove('active');
                    backdrop.setAttribute('aria-hidden', 'true');
                }
                document.body.classList.remove('menu-open', 'nav-drawer-open');
                toggle.focus();
            }

            // Toggle click
            toggle.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (navLinks.classList.contains('active')) {
                    closeMenu();
                } else {
                    openMenu();
                }
            });

            // Close button click
            if (closeBtn) {
                closeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    closeMenu();
                });
            }

            // Backdrop tap
            if (backdrop) {
                backdrop.addEventListener('click', (e) => {
                    e.preventDefault();
                    closeMenu();
                });
            }

            // Link click closes menu
            navLinks.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    closeMenu();
                });
            });

            // Outside tap closes menu
            document.addEventListener('click', (e) => {
                if (!toggle.contains(e.target) && !navLinks.contains(e.target)) {
                    if (navLinks.classList.contains('active')) {
                        closeMenu();
                    }
                }
            });

            // Escape key closes menu
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && navLinks.classList.contains('active')) {
                    closeMenu();
                }
            });

            // Navbar Logout Confirmation
            let isNavLoggingOut = false;
            const navLogoutBtn = document.getElementById('navbar-logout-btn');
            const navLogoutForm = document.getElementById('navbar-logout-form');
            if (navLogoutBtn) {
                navLogoutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (isNavLoggingOut) return;
                    closeMenu();
                    if (typeof window.ccaConfirmLogout === 'function') {
                        window.ccaConfirmLogout(navLogoutForm);
                    } else if (confirm('Are you sure you want to log out?')) {
                        isNavLoggingOut = true;
                        navLogoutBtn.style.pointerEvents = 'none';
                        if (navLogoutForm) navLogoutForm.submit();
                    }
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initCcaDrawer);
        } else {
            initCcaDrawer();
        }
    })();
</script>
@endonce
