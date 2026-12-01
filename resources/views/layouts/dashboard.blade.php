<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() {
            if (window.innerWidth >= 993 && localStorage.getItem('sidebar-collapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-visual">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal') - Christ Centered Academy</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#07095a">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="e-CCA">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192x192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    <!-- Preload Critical Above-The-Fold Brand Assets (LCP) -->
    <link rel="preload" as="image" href="{{ asset('images/logo1.png') }}" type="image/png" fetchpriority="high">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap">
    <!-- Authentication Context -->
    @php
        $isAdminDashboard = auth()->check() && (auth()->user()->role === 'admin' || !empty(auth()->user()->admin_role));
    @endphp
    <meta name="cca-is-admin" content="{{ $isAdminDashboard ? '1' : '0' }}">
    <script>
        window.__CCA_AUTH__ = {
            isAdmin: {{ $isAdminDashboard ? 'true' : 'false' }},
            role: "{{ auth()->check() ? auth()->user()->role : 'guest' }}",
            isIframe: (window.self !== window.top)
        };
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --portal-navy: #07095a;
            --portal-navy-dark: #030443;
            --portal-red: #cf0707;
            --portal-paper: #fbf7f7;
            --portal-panel: #ffffff;
            --portal-line: #d7d2d2;
            --portal-muted: #5d6170;
        }

        body {
            background: var(--portal-paper);
            overflow-x: hidden;
        }

        #offline-banner {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 16px;
            background: #991b1b;
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            text-align: center;
            box-shadow: 0 3px 12px rgba(127, 29, 29, 0.25);
        }

        #offline-banner[hidden] {
            display: none;
        }

        .dashboard-layout {
            display: flex;
            min-height: 100vh;
            min-height: 100dvh;
            background: var(--portal-paper);
        }

        .sidebar {
            width: 230px;
            background: var(--portal-navy);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: fixed;
            top: 68px;
            left: 0;
            bottom: 0;
            overflow: visible;
            z-index: 100;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 18px 20px 8px;
            flex-shrink: 0;
            text-align: center;
        }

        .sidebar-nav-title {
            font-family: var(--font-heading);
            font-size: 0.86rem;
            font-weight: 800;
            color: #ffffff;
        }

        .sidebar-nav {
            padding: 0 16px 90px;
            flex: 1;
            overflow-y: auto;
            position: relative;
            z-index: 5;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.25) transparent;
        }

        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.28); border-radius: 999px; }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 32px;
            padding: 7px 12px;
            margin: 2px 8px;
            border-radius: 8px;
            color: rgba(255,255,255,0.88);
            text-decoration: none;
            font-size: 0.77rem;
            line-height: 1.25;
            font-weight: 500;
            white-space: normal;
            word-break: break-word;
            position: relative;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-nav a:hover {
            background: rgba(255,255,255,0.12);
            color: #ffffff;
            transform: translateX(2px);
        }

        .sidebar-nav a.active {
            background: rgba(255,255,255,0.18);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0,0,0,0.14);
        }

        .sidebar-nav a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 6px;
            bottom: 6px;
            width: 3.5px;
            border-radius: 4px;
            background: #f4d03f;
        }

        .sidebar-nav a i[data-lucide],
        .sidebar-nav a svg.lucide {
            width: 15px !important;
            height: 15px !important;
            flex: 0 0 auto;
            opacity: 0.9;
        }

        .sidebar-nav a:hover i[data-lucide],
        .sidebar-nav a:hover svg.lucide,
        .sidebar-nav a.active i[data-lucide],
        .sidebar-nav a.active svg.lucide {
            opacity: 1;
        }

        /* Align top-level standalone nav links (e.g. Dashboard, Document Requests) flush with .nav-accordion-header */
        .sidebar-nav > a {
            margin: 2px 0;
            padding: 6px 8px;
            gap: 8px;
            min-height: 28px;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .sidebar-nav > a i[data-lucide],
        .sidebar-nav > a svg.lucide {
            width: 14px !important;
            height: 14px !important;
        }

        .sidebar-label {
            display: block;
            padding: 10px 4px 4px;
            color: rgba(255,255,255,0.55);
            font-size: 0.58rem;
            font-weight: 800;
            line-height: 1.05;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        /* --- Accordion Submenus --- */

        .nav-accordion-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-height: 28px;
            padding: 6px 8px;
            color: rgba(255, 255, 255, 0.92);
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            border-radius: 6px;
            user-select: none;
            transition: background 0.18s ease, color 0.18s ease;
            margin-top: 3px;
        }

        .nav-accordion-header:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        .nav-accordion-header.active-group {
            color: #f4d03f;
            background: rgba(255, 255, 255, 0.08);
        }

        .nav-accordion-header .chevron-icon {
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            width: 13px !important;
            height: 13px !important;
            opacity: 0.7;
            flex-shrink: 0;
        }

        .nav-accordion-header.open .chevron-icon {
            transform: rotate(90deg);
            opacity: 1;
        }

        .nav-accordion-content {
            display: none;
            padding-left: 10px;
            margin-top: 2px;
            margin-bottom: 4px;
            border-left: 2px solid rgba(255, 255, 255, 0.18);
        }

        .nav-accordion-content.open {
            display: block;
        }

        /* --- Nested Sub-Accordion / Dropdown (Registration Hub) --- */
        .nav-sub-group {
            margin: 2px 0;
        }

        .nav-sub-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            min-height: 28px;
            padding: 6px 8px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            border-radius: 6px;
            user-select: none;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .nav-sub-header:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        .nav-sub-header.active-sub {
            color: #f4d03f;
            background: rgba(255, 255, 255, 0.06);
            font-weight: 700;
        }

        .nav-sub-header .chevron-icon {
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            width: 12px !important;
            height: 12px !important;
            opacity: 0.7;
            flex-shrink: 0;
        }

        .nav-sub-header.open .chevron-icon {
            transform: rotate(90deg);
            opacity: 1;
        }

        .nav-sub-content {
            display: none;
            padding-left: 8px;
            margin-top: 2px;
            margin-bottom: 3px;
            border-left: 1.5px dashed rgba(255, 255, 255, 0.22);
        }

        .nav-sub-content.open {
            display: block;
        }

        .nav-sub-content a {
            min-height: 28px;
            padding: 5px 8px !important;
            margin: 2px 0 !important;
            font-size: 0.73rem !important;
        }

        .nav-sub-content a i[data-lucide],
        .nav-sub-content a svg.lucide {
            width: 13px !important;
            height: 13px !important;
        }

        /* --- Collapsed Rail Mode: Floating Tooltips & Submenu Popovers (Approach A) --- */
        html.sidebar-collapsed .sidebar-header .sidebar-nav-title {
            display: none !important;
        }

        html.sidebar-collapsed .sidebar-label {
            opacity: 0;
            height: 4px;
            padding: 0;
            margin: 0;
            overflow: hidden;
        }


        html.sidebar-collapsed .nav-accordion-group {
            position: relative;
        }

        html.sidebar-collapsed .nav-accordion-header {
            justify-content: center;
            padding: 8px 0;
            margin-top: 4px;
        }

        html.sidebar-collapsed .nav-accordion-header .chevron-icon,
        html.sidebar-collapsed .nav-accordion-header span {
            display: none !important;
        }

        html.sidebar-collapsed .nav-accordion-header i[data-lucide] {
            margin: 0 !important;
        }

        html.sidebar-collapsed .nav-accordion-content {
            display: none !important;
        }

        /* Hover Group: Floating Popover Submenu */
        html.sidebar-collapsed .nav-accordion-group:hover .nav-accordion-content {
            display: block !important;
            position: fixed;
            left: 72px;
            width: 210px;
            background: #001948;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
            padding: 8px;
            z-index: 1050;
            animation: popoverFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-accordion-content a {
            display: flex !important;
            align-items: center;
            gap: 8px;
            padding: 7px 10px !important;
            font-size: 0.76rem !important;
            color: rgba(255,255,255,0.9);
            border-radius: 5px;
            text-decoration: none;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-accordion-content a:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-accordion-content a span {
            display: inline !important;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-sub-header {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            padding: 6px 8px;
            font-size: 0.74rem;
            color: rgba(255, 255, 255, 0.9);
            border-radius: 5px;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-sub-header span {
            display: inline !important;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-sub-header .chevron-icon {
            display: inline-block !important;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-sub-group:hover .nav-sub-content {
            display: block !important;
        }

        html.sidebar-collapsed .nav-accordion-group:hover .nav-sub-content a {
            padding: 5px 8px !important;
            font-size: 0.72rem !important;
        }

        /* Hover Single Nav Link: Floating Tooltip */
        html.sidebar-collapsed .sidebar-nav > a[data-tooltip] {
            position: relative;
            justify-content: center;
            padding: 10px 0;
        }

        html.sidebar-collapsed .sidebar-nav > a[data-tooltip] span {
            display: none;
        }

        html.sidebar-collapsed .sidebar-nav > a[data-tooltip]:hover::after {
            content: attr(data-tooltip);
            position: fixed;
            left: 72px;
            background: #001948;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            white-space: nowrap;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 1050;
            pointer-events: none;
            animation: popoverFadeIn 0.18s ease-out;
        }

        @keyframes popoverFadeIn {
            from { opacity: 0; transform: translateX(-6px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .sidebar-art {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 112px;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23ffde1b' d='M0 0 C 400 0, 500 100, 1000 100 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
            background-size: 100% 100%;
            background-repeat: no-repeat;
            background-position: bottom;
        }

        .sidebar-art::before,
        .sidebar-art::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            background-size: 100% 100%;
            background-repeat: no-repeat;
            background-position: bottom;
        }

        .sidebar-art::before {
            height: 92px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23e0130d' d='M0 0 C 400 0, 500 100, 1000 100 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
            z-index: 2;
        }

        .sidebar-art::after {
            height: 72px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23143a91' d='M0 0 C 400 0, 500 100, 1000 100 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
            z-index: 3;
        }

        .sidebar-footer {
            display: none;
        }

        .topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            min-height: 68px;
            padding: 0 32px 0 20px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            z-index: 120;
            border-top: none;
            border-bottom: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(0, 0, 0, 0.02);
        }

        .topbar-left,
        .topbar-right,
        .topbar-brand,
        .topbar-user {
            display: flex;
            align-items: center;
        }

        .topbar-left { gap: 18px; min-width: 0; }
        .topbar-right { gap: 12px; flex-shrink: 0; }
        .topbar-brand {
            gap: 8px;
            min-width: 190px;
            text-decoration: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .topbar-brand:hover {
            opacity: 0.9;
        }

        .topbar-brand-img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            flex: 0 0 auto;
        }

        .topbar-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.03;
        }

        .topbar-brand-name {
            font-family: var(--font-heading);
            font-size: 0.76rem;
            font-weight: 800;
            color: var(--portal-red);
            text-transform: uppercase;
        }

        .topbar-brand-sub {
            font-family: var(--font-heading);
            font-size: 0.72rem;
            font-weight: 800;
            color: #0f2794;
            text-transform: uppercase;
        }

        .topbar h2 {
            margin: 0;
            font-family: var(--font-heading);
            color: #000000;
            font-size: 1.08rem;
            font-weight: 800;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .topbar-divider { display: none; }

        .topbar-notification {
            position: relative;
            width: 38px;
            height: 38px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: var(--portal-navy);
            border-radius: 50%;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            box-shadow: 0 1px 3px rgba(7, 9, 90, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .topbar-notification:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: var(--portal-navy);
            box-shadow: 0 3px 10px rgba(7, 9, 90, 0.08);
            transform: translateY(-1px);
        }

        .topbar-notification:active,
        .topbar-notification[aria-expanded="true"] {
            background: #f1f5f9;
            border-color: var(--portal-navy);
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
            transform: translateY(0);
        }

        .topbar-notification:focus-visible {
            outline: none;
            border-color: var(--portal-navy);
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.2);
        }

        .topbar-notification-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 9999px;
            background: var(--portal-red);
            color: #ffffff;
            border: 2px solid #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.62rem;
            font-weight: 800;
            line-height: 1;
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.3);
            pointer-events: none;
        }

        /* Notification Dropdown Popover */
        .notification-dropdown {
            position: absolute;
            top: 48px;
            right: 0;
            width: 320px;
            background: #ffffff;
            border: 1px solid var(--portal-line);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            display: none;
            flex-direction: column;
            z-index: 1000;
            overflow: hidden;
            animation: dropIn 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes dropIn {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .notification-dropdown.open {
            display: flex;
        }

        .notification-dropdown-header {
            padding: 12px 16px;
            background: #f8f9fc;
            border-bottom: 1px solid var(--portal-line);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-dropdown-header h4 {
            margin: 0;
            font-family: var(--font-heading);
            font-size: 0.76rem;
            font-weight: 800;
            color: var(--portal-navy-dark);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .notification-dropdown-body {
            max-height: 280px;
            overflow-y: auto;
        }

        .notification-item {
            display: flex;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid #f3f4f6;
            text-decoration: none;
            color: inherit;
            transition: background 0.15s;
        }

        .notification-item:hover {
            background: #f9fafb;
        }

        .notification-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #143a91, #1e4db5);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.76rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .notification-avatar.parent {
            background: linear-gradient(135deg, #b45309, #d97706);
        }

        .notification-details {
            flex: 1;
            min-width: 0;
        }

        .notification-sender {
            font-weight: 700;
            font-size: 0.78rem;
            color: var(--portal-navy-dark);
        }

        .notification-text {
            font-size: 0.72rem;
            color: var(--portal-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
        }

        .notification-time {
            font-size: 0.64rem;
            color: #9ca3af;
            margin-top: 3px;
        }

        .notification-empty {
            padding: 24px;
            text-align: center;
            color: var(--portal-muted);
            font-size: 0.76rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .topbar-user {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 3px 12px 3px 4px;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 9999px;
            min-width: 0;
            cursor: pointer;
            user-select: none;
            box-shadow: 0 1px 3px rgba(7, 9, 90, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .topbar-user:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            box-shadow: 0 3px 10px rgba(7, 9, 90, 0.08);
            transform: translateY(-1px);
        }

        .topbar-user:active,
        .topbar-user[aria-expanded="true"] {
            background: #f8fafc;
            border-color: var(--portal-navy);
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
            transform: translateY(0);
        }

        .topbar-user:focus-visible {
            outline: none;
            border-color: var(--portal-navy);
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.2);
        }

        .topbar-user-chevron {
            color: #64748b;
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), color 0.2s ease;
            flex-shrink: 0;
            width: 14px;
            height: 14px;
            margin-left: 2px;
        }

        .topbar-user:hover .topbar-user-chevron {
            color: var(--portal-navy);
        }

        .topbar-user[aria-expanded="true"] .topbar-user-chevron {
            transform: rotate(180deg);
            color: var(--portal-navy);
        }

        /* User Profile Dropdown Popover */
        .user-profile-dropdown {
            position: absolute;
            top: 48px;
            right: 0;
            width: 260px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12), 0 1px 3px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
            display: none;
            flex-direction: column;
            z-index: 1050;
            overflow: hidden;
            animation: fadeIn 0.15s ease-out;
        }

        .user-profile-dropdown.open {
            display: flex;
        }

        .user-dropdown-header {
            padding: 14px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
        }

        .user-dropdown-body {
            padding: 6px;
        }

        .user-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            text-decoration: none;
            color: #334155;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.15s ease;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            box-sizing: border-box;
        }

        .user-dropdown-item:hover {
            background: #f1f5f9;
            color: #07095a;
        }

        .user-dropdown-item.dropdown-logout-btn:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        .topbar-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1.5px solid rgba(7, 9, 90, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #07095a 0%, #17358f 100%);
            color: #ffffff;
            font-family: var(--font-heading);
            font-weight: 800;
            font-size: 0.78rem;
            letter-spacing: 0.02em;
            box-shadow: 0 1px 3px rgba(7, 9, 90, 0.15);
            overflow: hidden;
            flex-shrink: 0;
        }

        .topbar-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            display: block;
        }

        .topbar-user-info {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
            min-width: 0;
            text-align: left;
        }

        .topbar-user-name {
            font-family: var(--font-heading);
            color: #0f172a;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            letter-spacing: 0.01em;
        }

        .topbar-user-role {
            color: #64748b;
            font-size: 0.62rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .topbar-home-btn {
            min-height: 32px;
            padding: 5px 12px;
            border: 1px solid rgba(7, 9, 90, 0.18);
            border-radius: 20px;
            background: #f8fafc;
            color: var(--portal-navy);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: var(--font-heading);
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            text-decoration: none;
            box-shadow: 0 1px 4px rgba(7, 9, 90, 0.08);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .topbar-home-btn:hover {
            background: var(--portal-navy);
            color: #ffffff;
            border-color: var(--portal-navy);
            box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
            transform: translateY(-1.5px);
        }

        .topbar-home-btn:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(7, 9, 90, 0.15);
        }

        .topbar-home-btn i[data-lucide],
        .topbar-home-btn svg {
            width: 14px !important;
            height: 14px !important;
            transition: transform 0.2s ease;
        }

        .topbar-home-btn:hover i[data-lucide],
        .topbar-home-btn:hover svg {
            transform: scale(1.12);
        }

        .logout-btn {
            min-height: 32px;
            padding: 6px 14px;
            border: 1px solid rgba(220, 38, 38, 0.4);
            border-radius: 20px;
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: var(--font-heading);
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.28);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .logout-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.5s ease;
        }

        .logout-btn:hover::before {
            left: 100%;
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.45);
            transform: translateY(-1.5px);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .logout-btn:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3);
        }

        .logout-btn i[data-lucide],
        .logout-btn svg {
            transition: transform 0.2s ease;
        }

        .logout-btn:hover i[data-lucide],
        .logout-btn:hover svg {
            transform: translateX(2px);
        }

        /* --- Reusable Portal Back Button (for each nav page) --- */
        .portal-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #07095a;
            border: 2px solid #07095a;
            padding: 8px 16px;
            border-radius: 12px;
            font-family: var(--font-heading);
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(7, 9, 90, 0.08);
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            margin-bottom: 16px;
            position: relative;
            overflow: hidden;
        }

        .portal-back-btn::before {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 222, 27, 0.35), transparent);
            transition: left 0.5s ease;
        }

        .portal-back-btn:hover::before {
            left: 100%;
        }

        .portal-back-btn:hover {
            background: #07095a;
            color: #ffde1b;
            border-color: #07095a;
            transform: translateX(-4px);
            box-shadow: 0 6px 18px rgba(7, 9, 90, 0.22);
        }

        .portal-back-btn i[data-lucide],
        .portal-back-btn svg {
            width: 15px !important;
            height: 15px !important;
            color: #cf0707;
            transition: transform 0.22s ease, color 0.22s ease;
        }

        .portal-back-btn:hover i[data-lucide],
        .portal-back-btn:hover svg {
            color: #ffde1b;
            transform: translateX(-3px);
        }

        .mobile-toggle-btn {
            display: none;
            width: 38px;
            height: 38px;
            border: 1px solid var(--portal-line);
            background: #ffffff;
            color: var(--portal-navy);
            cursor: pointer;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .mobile-toggle-btn:hover {
            background: var(--portal-navy);
            color: #ffffff;
            border-color: var(--portal-navy);
        }

        .sidebar-toggle-container {
            position: absolute;
            top: 20px;
            right: -12px;
            z-index: 150;
        }

        /* When collapsed, we keep it floating exactly on the collapsed border line */
        html.sidebar-collapsed .sidebar-toggle-container {
            right: -12px;
        }

        .sidebar-toggle {
            display: inline-flex;
            width: 24px;
            height: 24px;
            border: 1px solid var(--portal-line);
            background: #ffffff;
            color: var(--portal-navy);
            cursor: pointer;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.16);
            transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-toggle:hover {
            background: var(--portal-navy);
            color: #ffffff;
            border-color: var(--portal-navy);
            transform: scale(1.15);
            box-shadow: 0 4px 12px rgba(7, 9, 90, 0.3);
        }

        .sidebar-toggle .icon-collapsed {
            display: none !important;
        }

        .sidebar-toggle .icon-expanded {
            display: inline-block !important;
        }

        html.sidebar-collapsed .sidebar-toggle .icon-collapsed {
            display: inline-block !important;
        }

        html.sidebar-collapsed .sidebar-toggle .icon-expanded {
            display: none !important;
        }

        /* Collapsed Sidebar on Desktop */
        @media (min-width: 993px) {
            .sidebar {
                transition: transform 0.3s ease, width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .main-content,
            .dashboard-footer {
                transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            /* Collapsed state overrides */
            html.sidebar-collapsed .sidebar {
                width: 70px !important;
            }

            html.sidebar-collapsed .main-content {
                margin-left: 70px !important;
            }

            html.sidebar-collapsed .dashboard-footer {
                margin-left: 70px !important;
            }

            /* Hide elements when collapsed */
            html.sidebar-collapsed .sidebar .sidebar-nav-title,
            html.sidebar-collapsed .sidebar .sidebar-label,
            html.sidebar-collapsed .sidebar .sidebar-nav a span,
            html.sidebar-collapsed .sidebar .sidebar-art,
            html.sidebar-collapsed .sidebar .sidebar-header {
                display: none !important;
            }

            /* Center icons in collapsed navigation links and hide raw text nodes */
            html.sidebar-collapsed .sidebar-nav a {
                justify-content: center;
                padding: 12px 0;
                border-left: none !important;
                border-radius: 8px;
                margin: 4px 12px;
                font-size: 0 !important;
                color: transparent !important;
            }

            html.sidebar-collapsed .sidebar-nav a i[data-lucide],
            html.sidebar-collapsed .sidebar-nav a svg.lucide {
                width: 18px !important;
                height: 18px !important;
                color: rgba(255, 255, 255, 0.92) !important;
                margin: 0 !important;
            }

            html.sidebar-collapsed .sidebar-nav a.active {
                background: rgba(255, 255, 255, 0.16) !important;
            }

            html.sidebar-collapsed .sidebar-nav a.active i[data-lucide],
            html.sidebar-collapsed .sidebar-nav a.active svg.lucide {
                color: #f4d03f !important;
            }
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 95;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        .main-content {
            flex: 1;
            min-width: 0;
            min-height: 100vh;
            margin-left: 230px;
            padding-top: 68px;
            display: flex;
            flex-direction: column;
        }

        .page-content {
            flex: 1;
            padding: 18px clamp(18px, 3vw, 34px) 58px;
            overflow-x: hidden;
        }

        .dashboard-content-shell {
            width: min(100%, 1160px);
            margin: 0 auto;
        }

        .dashboard-footer {
            min-height: 36px;
            margin-left: 230px;
            background: var(--portal-navy);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.62rem;
            position: fixed;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 90;
        }

        .dashboard-toolbar,
        .dashboard-panel,
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .dashboard-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding: 16px 20px;
            margin-bottom: 20px;
        }

        .dashboard-toolbar h3,
        .dashboard-panel h4 {
            margin: 0;
            color: #07095a;
            font-family: var(--font-heading);
            font-size: 1.05rem;
            font-weight: 800;
        }

        .dashboard-toolbar p {
            margin: 3px 0 0;
            color: var(--portal-muted);
            font-size: 0.84rem;
            line-height: 1.4;
        }

        .dashboard-panel,
        .card {
            padding: 20px 24px;
            margin-bottom: 20px;
        }

        .dashboard-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .dashboard-grid-2,
        .dashboard-grid-3,
        .dashboard-grid-4,
        .page-content .grid-2,
        .page-content .grid-3,
        .page-content .grid-4 {
            display: grid;
            gap: 16px;
        }

        .dashboard-grid-2,
        .page-content .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dashboard-grid-3,
        .page-content .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dashboard-grid-4,
        .page-content .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

        .dashboard-stat {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--portal-navy);
            border-radius: 14px;
            padding: 18px 20px;
            min-width: 0;
            box-shadow: 0 4px 15px rgba(7, 9, 90, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .dashboard-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
        }

        .dashboard-stat.warning { border-top-color: var(--warning); }
        .dashboard-stat.gold { border-top-color: #d4af37; }

        .dashboard-stat-label {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--portal-muted);
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .dashboard-stat-value {
            margin-top: 6px;
            color: #07095a;
            font-family: var(--font-heading);
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .dashboard-stat-note {
            margin: 5px 0 0;
            color: var(--portal-muted);
            font-size: 0.76rem;
            line-height: 1.35;
        }

        /* ─── Modernized Universal Data Table Container ─── */
        .dashboard-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #ffffff;
        }

        .dashboard-table-wrap table {
            min-width: 600px;
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.85rem;
            background: #ffffff;
        }

        .dashboard-table-wrap th {
            padding: 13px 16px;
            background: #07095a !important;
            color: #ffffff !important;
            font-family: var(--font-heading);
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            border: none;
            white-space: nowrap;
        }

        .dashboard-table-wrap th,
        .dashboard-table-wrap thead th,
        .dashboard-table-wrap th span,
        .dashboard-table-wrap th a,
        .dashboard-table-wrap th div,
        .dashboard-table-wrap th p {
            color: #ffffff !important;
            background-color: #07095a !important;
        }

        .dashboard-table-wrap table thead tr {
            background-color: #07095a !important;
        }

        .dashboard-table-wrap td {
            padding: 12px 16px;
            border-top: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .dashboard-table-wrap tbody tr:hover td {
            background: #f8fafc;
        }

        /* ─── Universal Pagination Sanitation & Styling ─── */
        nav[aria-label*="Pagination"] svg,
        nav[role="navigation"] svg {
            width: 15px !important;
            height: 15px !important;
            display: inline-block;
            vertical-align: middle;
        }

        nav[aria-label*="Pagination"] p,
        nav[role="navigation"] p {
            margin: 0;
            font-size: 0.82rem;
            color: #64748b;
        }

        /* ─── Shared Brand Hero Banner (Parity with Student & Parent Portals) ─── */
        .admin-hero-banner {
            background: linear-gradient(135deg, #07095a 0%, #143a91 60%, #030443 100%);
            border-radius: 20px;
            padding: clamp(20px, 3vw, 28px);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(7, 9, 90, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 222, 27, 0.2);
        }
        .admin-hero-banner::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 222, 27, 0.22) 0%, transparent 70%);
            pointer-events: none;
        }
        .admin-hero-banner::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: 30%;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(207, 7, 7, 0.18) 0%, transparent 70%);
            pointer-events: none;
        }
        .admin-hero-content {
            position: relative;
            z-index: 2;
        }
        .admin-hero-title {
            margin: 0;
            font-family: var(--font-heading);
            font-size: clamp(1.25rem, 2.5vw, 1.65rem);
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .admin-hero-subtitle {
            margin: 4px 0 0 0;
            color: #ffde1b;
            font-size: 0.88rem;
            font-weight: 600;
            line-height: 1.4;
        }
        .admin-hero-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            position: relative;
            z-index: 2;
        }

        /* ─── CCA Hero Action Button System (Super Admin & Portals) ─── */
        .admin-hero-actions a,
        .admin-hero-actions button:not(.lang-btn),
        .hero-actions a:not(.lang-btn),
        .hero-actions button:not(.lang-btn),
        .btn-hero-gold,
        .btn-hero-glass,
        .settings-hero .btn-cca-primary,
        .settings-hero-btn,
        .discount-hero-actions a,
        .discount-hero-actions button,
        .installment-hero-actions a,
        .installment-hero-actions button {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            min-height: 42px !important;
            padding: 0 18px !important;
            border-radius: 12px !important;
            font-family: var(--font-heading, inherit) !important;
            font-size: 0.86rem !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1) !important;
            white-space: nowrap !important;
            box-sizing: border-box !important;
        }

        .admin-hero-actions a svg,
        .admin-hero-actions button:not(.lang-btn) svg,
        .hero-actions a:not(.lang-btn) svg,
        .hero-actions button:not(.lang-btn) svg,
        .btn-hero-gold svg,
        .btn-hero-glass svg,
        .settings-hero-btn svg,
        .admin-hero-actions a [data-lucide],
        .admin-hero-actions button:not(.lang-btn) [data-lucide],
        .hero-actions a:not(.lang-btn) [data-lucide],
        .hero-actions button:not(.lang-btn) [data-lucide],
        .btn-hero-gold [data-lucide],
        .btn-hero-glass [data-lucide] {
            width: 16px !important;
            height: 16px !important;
            flex-shrink: 0 !important;
        }

        /* Tier 1: Gold Primary CTA */
        .btn-hero-gold,
        a.btn-hero-gold,
        button.btn-hero-gold,
        .admin-hero-actions .btn-gold,
        .admin-hero-actions .btn-hero-gold,
        .admin-hero-actions .btn-primary:not(.btn-hero-glass),
        .hero-actions .btn-hero-gold,
        .discount-hero .btn-gold,
        .installment-hero .btn-gold {
            background: linear-gradient(135deg, #ffde1b 0%, #f4d03f 100%) !important;
            color: #07095a !important;
            border: 1px solid #e2be12 !important;
            font-weight: 800 !important;
            box-shadow: 0 4px 18px rgba(255, 222, 27, 0.4), 0 2px 6px rgba(0, 0, 0, 0.2), inset 0 1px 1px rgba(255, 255, 255, 0.6) !important;
        }
        .btn-hero-gold:hover,
        a.btn-hero-gold:hover,
        button.btn-hero-gold:hover,
        .admin-hero-actions .btn-gold:hover,
        .admin-hero-actions .btn-hero-gold:hover,
        .admin-hero-actions .btn-primary:not(.btn-hero-glass):hover,
        .hero-actions .btn-hero-gold:hover,
        .discount-hero .btn-gold:hover,
        .installment-hero .btn-gold:hover {
            background: linear-gradient(135deg, #ffe54c 0%, #f7dc6f 100%) !important;
            color: #030443 !important;
            border-color: #f1c40f !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 26px rgba(255, 222, 27, 0.58), 0 3px 10px rgba(0, 0, 0, 0.25) !important;
        }
        .btn-hero-gold:active,
        a.btn-hero-gold:active,
        button.btn-hero-gold:active,
        .admin-hero-actions .btn-gold:active,
        .admin-hero-actions .btn-hero-gold:active,
        .admin-hero-actions .btn-primary:not(.btn-hero-glass):active,
        .hero-actions .btn-hero-gold:active,
        .discount-hero .btn-gold:active,
        .installment-hero .btn-gold:active {
            transform: translateY(0) !important;
            box-shadow: 0 2px 8px rgba(255, 222, 27, 0.3) !important;
        }

        /* Tier 2: Frosted Glass Soft White Secondary CTA */
        .btn-hero-glass,
        a.btn-hero-glass,
        button.btn-hero-glass,
        .admin-hero-actions .btn-navy,
        .admin-hero-actions .btn-outline,
        .admin-hero-actions .btn-hero-glass,
        .admin-hero-actions .btn-white,
        .hero-actions .btn-hero-glass,
        .settings-hero .btn-cca-primary,
        .settings-hero-btn,
        .discount-hero .btn:not(.btn-gold),
        .installment-hero .btn:not(.btn-gold) {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.18) 0%, rgba(255, 255, 255, 0.08) 100%) !important;
            color: #ffffff !important;
            border: 1.5px solid rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 20px rgba(255, 255, 255, 0.26), 0 2px 6px rgba(0, 0, 0, 0.2), inset 0 1px 1px rgba(255, 255, 255, 0.45) !important;
        }
        .btn-hero-glass:hover,
        a.btn-hero-glass:hover,
        button.btn-hero-glass:hover,
        .admin-hero-actions .btn-navy:hover,
        .admin-hero-actions .btn-outline:hover,
        .admin-hero-actions .btn-hero-glass:hover,
        .admin-hero-actions .btn-white:hover,
        .hero-actions .btn-hero-glass:hover,
        .settings-hero .btn-cca-primary:hover,
        .settings-hero-btn:hover,
        .discount-hero .btn:not(.btn-gold):hover,
        .installment-hero .btn:not(.btn-gold):hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.15) 100%) !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.8) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 28px rgba(255, 255, 255, 0.44), 0 3px 10px rgba(0, 0, 0, 0.25), inset 0 1px 2px rgba(255, 255, 255, 0.65) !important;
        }
        .btn-hero-glass:active,
        a.btn-hero-glass:active,
        button.btn-hero-glass:active,
        .admin-hero-actions .btn-navy:active,
        .admin-hero-actions .btn-outline:active,
        .admin-hero-actions .btn-hero-glass:active,
        .admin-hero-actions .btn-white:active,
        .hero-actions .btn-hero-glass:active,
        .settings-hero .btn-cca-primary:active,
        .settings-hero-btn:active,
        .discount-hero .btn:not(.btn-gold):active,
        .installment-hero .btn:not(.btn-gold):active {
            transform: translateY(0) !important;
            box-shadow: 0 2px 10px rgba(255, 255, 255, 0.2) !important;
        }

        .btn-hero-glass svg,
        .btn-hero-glass [data-lucide],
        .admin-hero-actions .btn-hero-glass [data-lucide],
        .hero-actions .btn-hero-glass [data-lucide] {
            color: #ffde1b !important;
        }

        /* Tier 3: Informational Status Badge / Filter Pill */
        .admin-hero-pill {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            min-height: 34px !important;
            padding: 4px 14px !important;
            background: rgba(255, 222, 27, 0.16) !important;
            border: 1px solid rgba(255, 222, 27, 0.4) !important;
            color: #ffde1b !important;
            border-radius: 999px !important;
            font-size: 0.76rem !important;
            font-weight: 800 !important;
            letter-spacing: 0.04em !important;
            text-transform: uppercase !important;
            backdrop-filter: blur(8px) !important;
            -webkit-backdrop-filter: blur(8px) !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15) !important;
            text-decoration: none !important;
        }
        a.admin-hero-pill:hover {
            background: rgba(255, 222, 27, 0.28) !important;
            border-color: rgba(255, 222, 27, 0.7) !important;
            transform: translateY(-1px) !important;
        }

        /* Split Button Harmonization in Hero */
        .admin-hero-actions .split-btn-group,
        .admin-hero-actions .split-button-group {
            display: inline-flex !important;
            align-items: stretch !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            box-shadow: 0 4px 18px rgba(255, 222, 27, 0.4), 0 2px 6px rgba(0, 0, 0, 0.2) !important;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }
        .admin-hero-actions .split-btn-group:hover,
        .admin-hero-actions .split-button-group:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 26px rgba(255, 222, 27, 0.58), 0 3px 10px rgba(0, 0, 0, 0.25) !important;
        }
        .admin-hero-actions .split-btn-group .btn,
        .admin-hero-actions .split-button-group .btn {
            border-radius: 0 !important;
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            min-height: 42px !important;
            height: 42px !important;
            transform: none !important;
        }
        .admin-hero-actions .split-btn-group .split-btn-primary,
        .admin-hero-actions .split-button-group .split-btn-primary {
            border-top-left-radius: 12px !important;
            border-bottom-left-radius: 12px !important;
            border-right: none !important;
            padding: 0 16px !important;
        }
        .admin-hero-actions .split-btn-group .split-btn-toggle,
        .admin-hero-actions .split-button-group .split-btn-toggle {
            border-top-right-radius: 12px !important;
            border-bottom-right-radius: 12px !important;
            border-left: 1.5px solid rgba(7, 9, 90, 0.18) !important;
            padding: 0 12px !important;
        }
        .admin-hero-actions .split-btn-group .split-btn-toggle:hover,
        .admin-hero-actions .split-button-group .split-btn-toggle:hover {
            background: linear-gradient(135deg, #f0cf10 0%, #e6c220 100%) !important;
        }

        /* ─── Shared Brand Metric Stat Grid ─── */
        .admin-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .admin-stat-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .admin-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(7, 9, 90, 0.07);
        }
        .admin-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .admin-stat-icon.icon-navy { background: #eff6ff; color: #07095a; }
        .admin-stat-icon.icon-gold { background: #fefce8; color: #b45309; }
        .admin-stat-icon.icon-emerald { background: #ecfdf5; color: #047857; }
        .admin-stat-icon.icon-red { background: #fef2f2; color: #cf0707; }
        .admin-stat-val {
            font-family: var(--font-heading);
            font-size: 1.55rem;
            font-weight: 800;
            color: #07095a;
            line-height: 1.1;
        }
        .admin-stat-label {
            color: #64748b;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-top: 3px;
        }
        .admin-stat-meta {
            font-size: 0.75rem;
            color: #475569;
            margin-top: 2px;
        }

        /* ─── Shared Brand Filter Toolbar ─── */
        .admin-filter-bar {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 16px 20px;
            margin-bottom: 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            align-items: center;
        }
        .admin-search-box,
        .admin-search-input-wrap,
        .admin-search-input:not(input) {
            position: relative;
            flex: 2;
            min-width: 220px;
        }
        input.admin-search-input,
        .admin-search-box input,
        .admin-search-input-wrap input,
        .admin-search-input:not(div):not(span) {
            width: 100%;
            height: 42px;
            padding: 10px 16px 10px 42px !important;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1 !important;
            font-size: 0.88rem !important;
            color: #1e293b !important;
            background: #ffffff !important;
            transition: all 0.2s ease !important;
            box-sizing: border-box !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            outline: none !important;
        }
        input.admin-search-input:focus,
        .admin-search-box input:focus,
        .admin-search-input-wrap input:focus,
        .admin-search-input:not(div):not(span):focus {
            outline: none !important;
            border-color: #07095a !important;
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12) !important;
            background: #ffffff !important;
        }
        .admin-search-box i,
        .admin-search-box svg,
        .admin-search-input-wrap i,
        .admin-search-input-wrap svg,
        div:has(> input.admin-search-input) i,
        div:has(> input.admin-search-input) svg,
        div:has(> .admin-search-input) i,
        div:has(> .admin-search-input) svg,
        .admin-search-input:not(input) i,
        .admin-search-input:not(input) svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: #94a3b8;
            pointer-events: none;
            z-index: 2;
        }
        .admin-select-pill {
            height: 42px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            font-size: 0.88rem;
            color: #334155;
            background: #ffffff;
            min-width: 150px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            box-sizing: border-box;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .admin-select-pill:focus {
            outline: none;
            border-color: #07095a;
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
        }

        /* ─── Universal Status Badges ─── */
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }
        .admin-badge.badge-enrolled, .admin-badge.badge-success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .admin-badge.badge-pending, .admin-badge.badge-warning {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .admin-badge.badge-dropped, .admin-badge.badge-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .admin-badge.badge-navy {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        .admin-badge.badge-gold {
            background: #fefce8;
            color: #854d0e;
            border: 1px solid #fef08a;
        }

        .alert-error {
            background: #fff5f5;
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #991b1b;
            padding: var(--space-md) var(--space-lg);
            border-radius: 12px;
            margin-bottom: 14px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }

        @media (max-width: 1200px) {
            .sidebar { width: 210px; }
            .main-content { margin-left: 210px; }
            .dashboard-footer { margin-left: 210px; }
        }

        @media (max-width: 992px) {
            .sidebar {
                top: 68px;
                width: 260px;
                transform: translateX(-100%);
                box-shadow: 4px 0 20px rgba(0,0,0,0.22);
            }

            .sidebar.open { transform: translateX(0); }
            .mobile-toggle-btn { display: inline-flex; }
            .main-content { margin-left: 0; }
            .dashboard-footer { display: none !important; }
            .dashboard-grid-3,
            .dashboard-grid-4,
            .page-content .grid-3,
            .page-content .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 768px) {
            .topbar {
                min-height: 64px;
                padding: 0 12px;
                gap: 10px;
            }

            .main-content { padding-top: 64px; }
            .sidebar { top: 64px; }
            .topbar-left { gap: 10px; }
            .topbar-brand { min-width: 0; }
            .topbar h2 { font-size: 0.9rem; max-width: 34vw; }
            .topbar-user-info { display: none; }
            .logout-btn { padding: 6px 8px; }
            .topbar-home-btn { padding: 6px 9px; }
            .topbar-home-btn .topbar-home-text { display: none; }
            .page-content { padding: 14px 12px 56px; }
            .dashboard-grid-2,
            .dashboard-grid-3,
            .dashboard-grid-4,
            .page-content .grid-2,
            .page-content .grid-3,
            .page-content .grid-4 { grid-template-columns: 1fr; }

            /* Mobile Notification Dropdown Popover Anchoring */
            .notification-dropdown {
                position: fixed !important;
                top: 66px !important;
                right: 12px !important;
                left: auto !important;
                width: min(340px, calc(100vw - 24px)) !important;
                max-width: calc(100vw - 24px) !important;
                border-radius: 14px !important;
                box-shadow: 0 16px 40px -4px rgba(7, 9, 90, 0.22), 0 4px 16px rgba(0, 0, 0, 0.08) !important;
                border: 1px solid rgba(226, 232, 240, 0.95) !important;
                z-index: 1050 !important;
            }

            .notification-dropdown-body {
                max-height: min(340px, calc(100vh - 200px)) !important;
            }

            /* Mobile User Profile Dropdown Popover Anchoring */
            .user-profile-dropdown {
                position: fixed !important;
                top: 66px !important;
                right: 12px !important;
                left: auto !important;
                width: min(290px, calc(100vw - 24px)) !important;
                max-width: calc(100vw - 24px) !important;
                border-radius: 14px !important;
                box-shadow: 0 16px 40px -4px rgba(7, 9, 90, 0.22), 0 4px 16px rgba(0, 0, 0, 0.08) !important;
                border: 1px solid rgba(226, 232, 240, 0.95) !important;
                z-index: 1050 !important;
            }
        }

        @media (max-width: 560px) {
            .topbar-brand-text { display: none; }
            .topbar h2 { max-width: 42vw; font-size: 0.82rem; }
            .topbar-avatar { width: 32px; height: 32px; font-size: 0.8rem; }
        }

        /* ============================================
           RESPONSIVE GRID UTILITIES (Auto-collapsing)
           ============================================ */
        .grid-responsive-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-md, 14px);
        }
        .grid-responsive-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: var(--space-md, 14px);
        }
        .grid-responsive-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--space-md, 14px);
        }

        /* Form grid: 2-col forms that collapse to 1-col */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-md, 14px);
        }
        .form-grid .full-width,
        .form-grid [style*="grid-column: span 2"],
        .form-grid .form-full {
            grid-column: 1 / -1;
        }

        /* Flex wrap utility for toolbars / action bars */
        .flex-responsive {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-sm, 8px);
            align-items: center;
        }

        @media (max-width: 992px) {
            .grid-responsive-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-responsive-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 640px) {
            .grid-responsive-2,
            .grid-responsive-3,
            .grid-responsive-4 {
                grid-template-columns: 1fr;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-grid .full-width,
            .form-grid [style*="grid-column: span 2"],
            .form-grid .form-full {
                grid-column: auto;
            }
        }

        /* =========================================================
           RESPONSIVE PORTAL BOTTOM NAV INTEGRATION (ADMIN, STUDENT, PARENT, TEACHER)
           Breakpoints: Desktop (≥ 1024px: Sidebar), Tablet & Mobile (< 1024px: Bottom Nav)
           ========================================================= */
        @media (max-width: 1023px) {
            body.portal-has-bottom-nav .sidebar,
            body.portal-has-bottom-nav .sidebar-overlay,
            body.portal-has-bottom-nav .sidebar-toggle,
            body.portal-has-bottom-nav .mobile-toggle-btn {
                display: none !important;
            }

            body.portal-has-bottom-nav .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            body.portal-has-bottom-nav .dashboard-footer {
                display: none !important;
            }

            body.portal-has-bottom-nav .page-content {
                padding-bottom: calc(76px + env(safe-area-inset-bottom, 0px) + 24px) !important;
            }

            body.portal-has-bottom-nav .topbar-home-btn {
                display: none !important;
            }

            body.portal-has-bottom-nav .chatbot-toggle,
            body.portal-has-bottom-nav .cca-explore-launcher,
            body.portal-has-bottom-nav .fab {
                bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px) !important;
            }

            body.portal-sheet-open .chatbot-toggle,
            body.portal-sheet-open .cca-explore-launcher,
            body.portal-sheet-open .fab {
                display: none !important;
                pointer-events: none !important;
            }
        }

        @media (max-width: 599px) {
            body.portal-has-bottom-nav .topbar {
                padding: 0 10px;
                gap: 8px;
            }

            body.portal-has-bottom-nav .topbar-brand-sub,
            body.portal-has-bottom-nav .topbar-user-role {
                display: none !important;
            }

            body.portal-has-bottom-nav .topbar h2 {
                font-size: 0.88rem !important;
                max-width: 36vw !important;
            }

            body.portal-has-bottom-nav .topbar-avatar {
                width: 32px !important;
                height: 32px !important;
            }

            body.portal-has-bottom-nav .logout-btn {
                display: inline-flex !important;
                padding: 6px 10px !important;
                min-height: 32px !important;
                font-size: 0.68rem !important;
                gap: 4px !important;
            }
        }

        @media (max-width: 480px) {
            body.portal-has-bottom-nav .logout-btn .logout-text,
            .logout-btn .logout-text {
                display: none !important;
            }

            body.portal-has-bottom-nav .logout-btn,
            .logout-btn {
                padding: 6px 8px !important;
                min-width: 32px !important;
                min-height: 32px !important;
                border-radius: 50% !important;
                justify-content: center !important;
            }
        }

        /* ==========================================================================
           GLOBAL PRINT STYLES
           Ensure mobile bottom nav, sidebars, headers, floating widgets, and interactive controls
           are strictly suppressed when printing from any portal or mobile browser.
           ========================================================================== */
        @media print {
            .portal-bnav,
            .portal-scrim,
            .portal-sheet,
            .portal-bottom-nav,
            .cca-public-bnav,
            .cca-public-scrim,
            .cca-public-sheet,
            .cca-mobile-bottom-nav,
            .bottom-nav,
            .sidebar,
            .sidebar-overlay,
            .mobile-toggle-btn,
            .sidebar-toggle,
            .topbar,
            .app-header,
            header,
            footer,
            .dashboard-footer,
            .chatbot-toggle,
            .chatbot-window,
            .cca-explore-launcher,
            .cca-side-dock,
            .fab,
            .no-print,
            .btn-print,
            .btn-print-schedule,
            .att-mobile-sticky-save,
            .chat-bottom-bar,
            #mobile-toggle-btn,
            #global-loader {
                display: none !important;
                visibility: hidden !important;
            }

            body, html {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            body.portal-has-bottom-nav,
            body {
                padding-bottom: 0 !important;
            }

            body.portal-has-bottom-nav .main-content,
            .main-content,
            .page-content,
            .dashboard-container,
            main {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
        }

        /* ==========================================================================
           UNIVERSAL RESPONSIVE TABLE-TO-CARD & OVERFLOW ENGINE
           ========================================================================== */
        .desktop-table-view {
            display: block;
        }

        .mobile-cards-view {
            display: none;
        }

        @media (max-width: 768px) {
            .desktop-table-view {
                display: none !important;
            }

            .mobile-cards-view {
                display: flex !important;
                flex-direction: column;
                gap: 12px;
                width: 100%;
            }

            /* Responsive filter & toolbar stacking */
            .admin-filter-bar {
                padding: 12px 14px;
                gap: 10px;
            }

            .admin-search-box,
            .admin-search-input-wrap,
            .admin-search-input:not(input) {
                flex: 1 1 100%;
                min-width: 0;
            }

            .admin-select-pill {
                flex: 1 1 100%;
                min-width: 0;
            }

            .admin-hero-banner {
                flex-direction: column;
                align-items: flex-start;
                padding: 18px 16px;
                gap: 14px;
            }

            .admin-hero-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .admin-hero-actions .btn,
            .admin-hero-actions a,
            .admin-hero-actions button {
                flex: 1 1 auto;
                justify-content: center;
                min-height: 42px;
            }

            /* Modal dialog responsive containment */
            .modal-content,
            .modal-dialog,
            .modal-card {
                max-width: calc(100vw - 24px) !important;
                margin-left: auto !important;
                margin-right: auto !important;
            }
        }

        @media print {
            .desktop-table-view {
                display: block !important;
            }
            .mobile-cards-view {
                display: none !important;
            }
        }

        /* Mobile Record Card System */
        .portal-card-record {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
            display: flex;
            flex-direction: column;
            gap: 12px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            position: relative;
        }

        .portal-card-record:hover {
            box-shadow: 0 4px 14px rgba(7, 9, 90, 0.08);
        }

        .portal-card-record-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }

        .portal-card-record-title {
            font-family: var(--font-heading);
            font-size: 0.94rem;
            font-weight: 800;
            color: #07095a;
            line-height: 1.3;
            word-break: break-word;
        }

        .portal-card-record-sub {
            font-size: 0.76rem;
            color: #64748b;
            margin-top: 3px;
            word-break: break-word;
        }

        .portal-card-record-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 14px;
            font-size: 0.82rem;
        }

        @media (max-width: 420px) {
            .portal-card-record-grid {
                grid-template-columns: 1fr;
            }
        }

        .portal-card-record-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .portal-card-record-item.full-width {
            grid-column: 1 / -1;
        }

        .portal-card-record-label {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
        }

        .portal-card-record-value {
            color: #1e293b;
            font-weight: 600;
            word-break: break-word;
            font-size: 0.82rem;
        }

        .portal-card-record-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
            margin-top: 2px;
        }

        .portal-card-record-actions .btn,
        .portal-card-record-actions button,
        .portal-card-record-actions a {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 8px;
        }

        /* ─── Universal Accessible Focus-Visible Ring System (WCAG 2.1 AA) ─── */
        :focus-visible {
            outline: 2px solid var(--portal-navy, #07095a) !important;
            outline-offset: 2px !important;
            box-shadow: 0 0 0 4px rgba(7, 9, 90, 0.18) !important;
        }
        input:focus-visible, select:focus-visible, textarea:focus-visible {
            border-color: var(--portal-navy, #07095a) !important;
        }

        /* ─── Universal High-Contrast Accessible Buttons ─── */
        .btn-gold {
            background: #f4d03f !important;
            color: #07095a !important;
            border: 1px solid #d4b126 !important;
            font-weight: 800 !important;
        }
        .btn-gold:hover {
            background: #e6c02e !important;
            color: #07095a !important;
        }
        .btn-navy {
            background: #07095a !important;
            color: #ffffff !important;
            border: 1px solid #07095a !important;
        }
        .btn-navy:hover {
            background: #0d1282 !important;
            color: #ffffff !important;
        }

        /* ─── Accessible Inline Submit Spinner & Loading State ─── */
        .cca-spinner-inline {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: currentColor;
            border-radius: 50%;
            animation: cca-spin 0.65s linear infinite;
            margin-right: 6px;
            vertical-align: middle;
        }
        @keyframes cca-spin {
            to { transform: rotate(360deg); }
        }
        button.btn-loading, input[type="submit"].btn-loading {
            cursor: not-allowed !important;
            opacity: 0.85 !important;
            pointer-events: none !important;
        }

        /* ─── Invalid Field Highlighting (Auto-surfaced on Validation Failure) ─── */
        .is-invalid, input.is-invalid, select.is-invalid, textarea.is-invalid {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
            animation: cca-shake 0.35s ease-in-out;
        }
        @keyframes cca-shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-4px); }
            40%, 80% { transform: translateX(4px); }
        }
    </style>
</head>
<body
    class="{{ Auth::check() ? 'portal-has-bottom-nav user-role-' . Auth::user()->role : '' }}"
    data-flash-success="{{ session('success') }}"
    data-flash-error="{{ session('error') ?? ($errors->any() ? $errors->first() : null) }}"
    data-flash-warning="{{ session('warning') }}"
    data-flash-info="{{ session('info') }}"
    data-errors-count="{{ $errors->count() }}"
    data-errors-fields="{{ $errors->any() ? json_encode($errors->keys()) : '' }}"
>
    <div id="global-loader" class="global-loader active">
        <div class="global-loader-spinner"></div>
    </div>

    <div id="offline-banner" role="status" aria-live="assertive" aria-hidden="true" hidden>
        <i data-lucide="wifi-off" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
        <span>You are offline. Some portal actions may be unavailable until your connection returns.</span>
    </div>

    <header class="topbar">
        <div class="topbar-left">
            <a href="{{ route('home') }}" class="topbar-brand" title="Back to Website Landing Page">
                <img src="{{ asset('images/logo1.png') }}" alt="CCA" class="topbar-brand-img">
                <div class="topbar-brand-text">
                    <span class="topbar-brand-name">Christ Centered</span>
                    <span class="topbar-brand-sub">Academy of Lipa City Inc.</span>
                </div>
            </a>
            <h2>@yield('page_title', 'Dashboard')</h2>
        </div>
        <div class="topbar-right">
            @php
                $notifFeed = ['unread_count' => 0, 'items' => []];
                if (Auth::check()) {
                    $notifFeed = \App\Services\NotificationService::getFeed(Auth::user(), limit: 6);
                }
                $unreadCount = $notifFeed['unread_count'];
                $notifItems = $notifFeed['items'];
            @endphp

            <div style="position: relative; display: inline-block;">
                <button type="button" class="topbar-notification" id="notification-bell-btn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false" title="Notifications">
                    <i data-lucide="bell" style="width:19px;height:19px;"></i>
                    @if($unreadCount > 0)
                        <span class="topbar-notification-badge" id="topbar-notif-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @else
                        <span class="topbar-notification-badge" id="topbar-notif-badge" style="display:none;">0</span>
                    @endif
                </button>

                {{-- Notification Dropdown Popover --}}
                <div class="notification-dropdown" id="notification-dropdown">
                    <div class="notification-dropdown-header" style="display:flex; justify-content:space-between; align-items:center; padding:12px 16px; border-bottom:1px solid #f1f5f9;">
                        <h4 style="margin:0; font-size:0.92rem; font-weight:700; color:var(--portal-navy);">Notifications</h4>
                        <div style="display:flex; align-items:center; gap:8px;">
                            @if($unreadCount > 0)
                                <span id="topbar-notif-header-count" style="font-size:0.65rem; background:rgba(7, 9, 90, 0.1); color:var(--portal-navy); padding:2px 8px; border-radius:10px; font-weight:800;">
                                    {{ $unreadCount }} New
                                </span>
                            @endif
                            <a href="{{ route('notifications.index', [], false) }}" style="font-size:0.75rem; color:var(--portal-navy); font-weight:600; text-decoration:none;">View All</a>
                        </div>
                    </div>
                    <div class="notification-dropdown-body" id="topbar-notif-list" style="max-height:340px; overflow-y:auto;">
                        @forelse($notifItems as $item)
                            <a href="{{ $item['action_url'] ?: route('notifications.index', [], false) }}" onclick="handleDropdownNotifClick(event, '{{ $item['id'] }}')" class="notification-item {{ !$item['is_read'] ? 'unread' : '' }}" style="display:flex; gap:12px; padding:12px 16px; text-decoration:none; border-bottom:1px solid #f8fafc; transition:background 0.15s ease; {{ !$item['is_read'] ? 'background:#fbfcfe;' : '' }}">
                                <div class="notification-avatar" style="width:34px; height:34px; border-radius:8px; background:{{ $item['accent_color'] }}15; color:{{ $item['accent_color'] }}; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <i data-lucide="{{ $item['icon'] ?? 'bell' }}" style="width:16px;height:16px;"></i>
                                </div>
                                <div class="notification-details" style="flex:1; min-width:0;">
                                    <div class="notification-sender" style="font-size:0.72rem; font-weight:700; color:{{ $item['accent_color'] }}; text-transform:uppercase;">
                                        {{ $item['category'] ?? 'Notice' }} &bull; {{ $item['sender_name'] ?? 'CCA' }}
                                    </div>
                                    <div class="notification-text" style="font-size:0.8rem; font-weight:600; color:var(--portal-navy); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ $item['title'] }}
                                    </div>
                                    <div style="font-size:0.75rem; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ $item['message'] }}
                                    </div>
                                    <div class="notification-time" style="font-size:0.68rem; color:#94a3b8; margin-top:2px;">
                                        {{ $item['time_ago'] }}
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="notification-empty" style="padding:28px 16px; text-align:center;">
                                <i data-lucide="bell-off" style="width:28px;height:28px;color:#9ca3af; margin:0 auto 8px auto; display:block;"></i>
                                <span style="font-size:0.85rem; font-weight:600; color:#4b5563; display:block;">No notifications</span>
                                <span style="font-size:0.7rem;color:#9ca3af;">You're all caught up!</span>
                            </div>
                        @endforelse
                    </div>
                    <div style="padding:8px 16px; text-align:center; background:#f8fafc; border-top:1px solid #e2e8f0;">
                        <a href="{{ route('notifications.index', [], false) }}" style="font-size:0.78rem; font-weight:700; color:var(--portal-navy); text-decoration:none; display:flex; align-items:center; justify-content:center; gap:4px;">
                            <span>Open Notification Center</span>
                            <i data-lucide="arrow-right" style="width:12px;height:12px;"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="topbar-user-wrapper" style="position: relative;">
                <button type="button" class="topbar-user" id="user-profile-btn" aria-haspopup="true" aria-expanded="false" title="Account Menu">
                    <div class="topbar-avatar">
                        @if(Auth::user()->avatar_url)
                            <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                        @else
                            <span>{{ Auth::user()->initials }}</span>
                        @endif
                    </div>
                    <div class="topbar-user-info">
                        <span class="topbar-user-name">{{ Auth::user()->name }}</span>
                        <span class="topbar-user-role">{{ Auth::user()->isAdmin() ? Auth::user()->admin_role_title : ucfirst(Auth::user()->role) }}</span>
                    </div>
                    <i data-lucide="chevron-down" class="topbar-user-chevron"></i>
                </button>

                {{-- User Profile Popover --}}
                <div class="user-profile-dropdown" id="user-profile-dropdown">
                    <div class="user-dropdown-header">
                        <div style="font-weight: 800; color: #07095a; font-size: 0.92rem;">{{ Auth::user()->name }}</div>
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px; word-break: break-all;">{{ Auth::user()->email }}</div>
                        <div style="margin-top: 8px;">
                            <span class="admin-badge badge-info" style="font-size: 0.7rem; padding: 2px 8px;">
                                {{ Auth::user()->isAdmin() ? Auth::user()->admin_role_title : ucfirst(Auth::user()->role) }}
                            </span>
                        </div>
                    </div>
                    <div class="user-dropdown-body">
                        @if(Route::has('password.change'))
                            <a href="{{ route('password.change') }}" class="user-dropdown-item">
                                <i data-lucide="key-round" style="width: 15px; height: 15px;"></i>
                                <span>Change Password</span>
                            </a>
                        @endif
                        <a href="{{ route('home') }}" target="_blank" class="user-dropdown-item">
                            <i data-lucide="globe" style="width: 15px; height: 15px;"></i>
                            <span>Public Website</span>
                            <i data-lucide="external-link" style="width: 12px; height: 12px; margin-left: auto; color: #94a3b8;"></i>
                        </a>
                        <div style="height: 1px; background: #f1f5f9; margin: 6px 0;"></div>
                        <form method="POST" action="{{ route('logout') }}" id="logout-form" style="margin: 0;">
                            @csrf
                            <button type="button" class="user-dropdown-item dropdown-logout-btn" id="logout-btn" aria-label="Log out of portal session">
                                <i data-lucide="log-out" style="width: 15px; height: 15px; color: #dc2626;"></i>
                                <span style="color: #dc2626; font-weight: 700;">Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            @if(Auth::check() && !Auth::user()->isAdmin())
                <button type="button" class="topbar-tour-btn" id="start-portal-tour-btn" title="Quick Feature Walkthrough" aria-label="Portal Walkthrough">
                    <i data-lucide="compass" style="width:16px;height:16px;"></i>
                    <span class="tour-btn-text">Tour</span>
                </button>
            @endif

            <a href="{{ route('home') }}" target="_blank" class="topbar-home-btn" title="View Public Website (opens in new tab)" data-tooltip="Public Website" style="margin-right: 4px;">
                <i data-lucide="globe"></i>
                <span class="topbar-home-text">Website</span>
                <i data-lucide="external-link" style="width: 11px; height: 11px; margin-left: 2px; opacity: 0.7;"></i>
            </a>
        </div>
    </header>

    <div class="dashboard-layout">
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <span class="sidebar-nav-title">
                    @if(Auth::user()->isAdmin()) {{ Auth::user()->admin_role_title }}
                    @elseif(Auth::user()->isTeacher()) Faculty Portal
                    @elseif(Auth::user()->isParent()) Parent Portal
                    @else e-CCA Portal
                    @endif
                </span>
            </div>

            <nav class="sidebar-nav">
                @if(Auth::user()->isAdmin())
                    {{-- Core Navigation --}}
                    <span class="sidebar-label">Navigation</span>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><i data-lucide="layout-dashboard"></i> <span>Dashboard</span></a>

                    {{-- Group 1: Academics & School Management --}}
                    @if(Auth::user()->hasAdminPermission('academics') || Auth::user()->hasAdminPermission('students') || Auth::user()->hasAdminPermission('staff'))
                        <span class="sidebar-label">Academics & School Management</span>

                        {{-- Sub-group: Academic Management --}}
                        @if(Auth::user()->hasAdminPermission('academics'))
                            @php
                                $isCurriculumSubActive = request()->routeIs(['admin.curriculum.*', 'admin.subjects.*', 'admin.assignments.*', 'admin.schedules.*', 'admin.rooms.*']);
                                $isCurriculumActive = request()->routeIs(['admin.school-years.*', 'admin.calendar.*', 'admin.grade-levels.*']) || $isCurriculumSubActive;
                            @endphp
                            <div class="nav-accordion-group">
                                <div class="nav-accordion-header {{ $isCurriculumActive ? 'open active-group' : '' }}" data-accordion="group-academics">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <i data-lucide="graduation-cap" style="width:14px;height:14px;"></i>
                                        <span>Academic Management</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="chevron-icon"></i>
                                </div>
                                <div class="nav-accordion-content {{ $isCurriculumActive ? 'open' : '' }}" id="group-academics">
                                    <a href="{{ route('admin.school-years.index') }}" class="{{ request()->routeIs('admin.school-years.*') ? 'active' : '' }}"><i data-lucide="calendar"></i> <span>Academic Years</span></a>
                                    <a href="{{ route('admin.calendar.index') }}" class="{{ request()->routeIs('admin.calendar.*') ? 'active' : '' }}"><i data-lucide="calendar-days"></i> <span>School Calendar</span></a>
                                    <a href="{{ route('admin.grade-levels.index') }}" class="{{ request()->routeIs('admin.grade-levels.*') ? 'active' : '' }}"><i data-lucide="layers"></i> <span>Grade Level & Advisory</span></a>

                                    <div class="nav-sub-group">
                                        <div class="nav-sub-header {{ $isCurriculumSubActive ? 'open active-sub' : '' }}" data-accordion="sub-curriculum-schedules">
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <i data-lucide="book-open-check" style="width:14px;height:14px;"></i>
                                                <span>Curriculum &amp; Schedules</span>
                                            </div>
                                            <i data-lucide="chevron-right" class="chevron-icon"></i>
                                        </div>
                                        <div class="nav-sub-content {{ $isCurriculumSubActive ? 'open' : '' }}" id="sub-curriculum-schedules">
                                            <a href="{{ route('admin.curriculum.index') }}" class="{{ request()->routeIs('admin.curriculum.*') ? 'active' : '' }}"><i data-lucide="layers"></i> <span>Unified Curriculum</span></a>
                                            <a href="{{ route('admin.subjects.index') }}" class="{{ request()->routeIs('admin.subjects.*') ? 'active' : '' }}"><i data-lucide="book-open"></i> <span>Subject Management</span></a>
                                            <a href="{{ route('admin.assignments.index') }}" class="{{ request()->routeIs('admin.assignments.*') ? 'active' : '' }}"><i data-lucide="clipboard-list"></i> <span>Teaching Loads</span></a>
                                            <a href="{{ route('admin.schedules.index') }}" class="{{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}"><i data-lucide="calendar-clock"></i> <span>Class Schedule</span></a>
                                            <a href="{{ route('admin.rooms.index') }}" class="{{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}"><i data-lucide="door-open"></i> <span>Room Management</span></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Sub-group: Student & Parent Management --}}
                        @if(Auth::user()->hasAdminPermission('students'))
                            @php
                                $isStudentsActive = request()->routeIs('admin.students.*');
                                $isParentsActive = request()->routeIs('admin.parents.*') || (request()->routeIs('admin.registration.*') && request('tab') === 'parents');
                                $isRegHubActive = request()->routeIs('admin.registration.*') && request('tab') !== 'parents';
                                $isStudentParentGroupActive = $isStudentsActive || $isParentsActive || $isRegHubActive;
                                $regQueueCount = \App\Models\Student::whereNull('credentials_sent_at')->orWhereDoesntHave('parents')->count();
                            @endphp
                            <div class="nav-accordion-group">
                                <div class="nav-accordion-header {{ $isStudentParentGroupActive ? 'open active-group' : '' }}" data-accordion="group-students-parents">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <i data-lucide="users" style="width:14px;height:14px;"></i>
                                        <span>Students &amp; Parent Management</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="chevron-icon"></i>
                                </div>
                                <div class="nav-accordion-content {{ $isStudentParentGroupActive ? 'open' : '' }}" id="group-students-parents">
                                    <a href="{{ route('admin.students.index') }}" class="{{ $isStudentsActive ? 'active' : '' }}" data-tooltip="Students">
                                        <i data-lucide="users"></i> <span>Students</span>
                                    </a>
                                    <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="{{ $isParentsActive ? 'active' : '' }}" data-tooltip="Parents &amp; Guardians">
                                        <i data-lucide="user"></i> <span>Parents &amp; Guardians</span>
                                    </a>
                                    <a href="{{ route('admin.registration.index') }}" class="{{ $isRegHubActive ? 'active' : '' }}" data-tooltip="Registration Hub">
                                        <i data-lucide="inbox"></i> <span>Registration Hub</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Sub-group: Grades & Reports --}}
                        @if(Auth::user()->hasAdminPermission('academics') || Auth::user()->hasAdminPermission('students'))
                            @php
                                $isReportCardsActive = request()->routeIs('admin.report-cards.*');
                            @endphp
                            <div class="nav-accordion-group">
                                <div class="nav-accordion-header {{ $isReportCardsActive ? 'open active-group' : '' }}" data-accordion="group-grades-reports">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <i data-lucide="file-spreadsheet" style="width:14px;height:14px;"></i>
                                        <span>Grades &amp; Reports</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="chevron-icon"></i>
                                </div>
                                <div class="nav-accordion-content {{ $isReportCardsActive ? 'open' : '' }}" id="group-grades-reports">
                                    <a href="{{ route('admin.report-cards.index') }}" class="{{ $isReportCardsActive ? 'active' : '' }}" data-tooltip="Report Cards (SF9)">
                                        <i data-lucide="award"></i> <span>Report Cards (SF9)</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Sub-group: Faculty Management --}}
                        @if(Auth::user()->hasAdminPermission('staff'))
                            @php
                                $isFacultyActive = request()->routeIs('admin.staff.*');
                            @endphp
                            <div class="nav-accordion-group">
                                <div class="nav-accordion-header {{ $isFacultyActive ? 'open active-group' : '' }}" data-accordion="group-faculty">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <i data-lucide="user-check" style="width:14px;height:14px;"></i>
                                        <span>Faculty Management</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="chevron-icon"></i>
                                </div>
                                <div class="nav-accordion-content {{ $isFacultyActive ? 'open' : '' }}" id="group-faculty">
                                    <a href="{{ route('admin.staff.index') }}" class="{{ request()->routeIs('admin.staff.*') ? 'active' : '' }}"><i data-lucide="users-round"></i> <span>Faculty & Staff Directory</span></a>
                                </div>
                            </div>
                        @endif
                    @endif

                    {{-- Group 2: Finance & Billing --}}
                    @if(Auth::user()->hasAdminPermission('finance'))
                        @php
                            $isFinanceActive = request()->routeIs(['admin.payments.*', 'admin.fees.*', 'admin.billing.*', 'admin.students.accounting-file*', 'admin.discounts.*', 'admin.installment-policies.*']);
                            $isAccountingFileActive = request()->routeIs(['admin.billing.accounting-files*', 'admin.students.accounting-file*', 'admin.billing.accounting-file*']);
                            $isBillingActive = request()->routeIs(['admin.billing.index', 'admin.billing.historical-import*']);
                        @endphp
                        <span class="sidebar-label">Finance</span>
                        <div class="nav-accordion-group">
                            <div class="nav-accordion-header {{ $isFinanceActive ? 'open active-group' : '' }}" data-accordion="group-finance">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i data-lucide="banknote" style="width:14px;height:14px;"></i>
                                    <span>Financial Management</span>
                                </div>
                                <i data-lucide="chevron-right" class="chevron-icon"></i>
                            </div>
                            <div class="nav-accordion-content {{ $isFinanceActive ? 'open' : '' }}" id="group-finance">
                                <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}"><i data-lucide="credit-card"></i> <span>Payment Transactions</span></a>
                                <a href="{{ route('admin.fees.index') }}" class="{{ request()->routeIs('admin.fees.*') ? 'active' : '' }}"><i data-lucide="wallet"></i> <span>Fee Structures</span></a>
                                <a href="{{ route('admin.billing.index') }}" class="{{ $isBillingActive ? 'active' : '' }}"><i data-lucide="calculator"></i> <span>Billing & Balances</span></a>
                                <a href="{{ route('admin.billing.accounting-files') }}" class="{{ $isAccountingFileActive ? 'active' : '' }}"><i data-lucide="file-spreadsheet"></i> <span>Pupil Accounting Files</span></a>
                                <a href="{{ route('admin.discounts.index') }}" class="{{ request()->routeIs('admin.discounts.*') ? 'active' : '' }}"><i data-lucide="tags"></i> <span>Discount Policies</span></a>
                                <a href="{{ route('admin.installment-policies.index') }}" class="{{ request()->routeIs('admin.installment-policies.*') ? 'active' : '' }}"><i data-lucide="calendar-clock"></i> <span>Installment Policies</span></a>
                            </div>
                        </div>
                    @endif

                    {{-- Standalone Navigation: Document Requests --}}
                    @if(Auth::user()->hasAdminPermission('documents'))
                        <span class="sidebar-label">Documents</span>
                        <a href="{{ route('admin.documents.index') }}" class="{{ request()->routeIs('admin.documents.*') ? 'active' : '' }}" data-tooltip="Document Requests">
                            <i data-lucide="file-text"></i> <span>Document Requests</span>
                        </a>
                    @endif

                    {{-- Group 3: Communication & CMS --}}
                    @if(Auth::user()->hasAdminPermission('communication'))
                        @php
                            $isCommActive = request()->routeIs(['admin.feedback.*', 'admin.reminders.*', 'admin.cms.*', 'admin.announcements.*']);
                        @endphp
                        <span class="sidebar-label">Communication & CMS</span>
                        <div class="nav-accordion-group">
                            <div class="nav-accordion-header {{ $isCommActive ? 'open active-group' : '' }}" data-accordion="group-comm">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i data-lucide="message-square" style="width:14px;height:14px;"></i>
                                    <span>Portal Communication</span>
                                </div>
                                <i data-lucide="chevron-right" class="chevron-icon"></i>
                            </div>
                            <div class="nav-accordion-content {{ $isCommActive ? 'open' : '' }}" id="group-comm">
                                <a href="{{ route('admin.feedback.index') }}" class="{{ request()->routeIs('admin.feedback.*') ? 'active' : '' }}"><i data-lucide="thumbs-up"></i> <span>User Feedback</span></a>
                                <a href="{{ route('admin.reminders.index') }}" class="{{ request()->routeIs('admin.reminders.index') ? 'active' : '' }}"><i data-lucide="bell-ring"></i> <span>Reminders Console</span></a>
                                <a href="{{ route('admin.cms.index') }}" class="{{ request()->routeIs('admin.cms.*') ? 'active' : '' }}"><i data-lucide="layout-panel-left"></i> <span>Landing Page Editor</span></a>
                                <a href="{{ route('admin.announcements.index') }}" class="{{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}"><i data-lucide="megaphone"></i> <span>Campus Announcements</span></a>
                            </div>
                        </div>
                    @endif

                    {{-- Group 4: Reports & Analytics --}}
                    @if(Auth::user()->hasAdminPermission('analytics'))
                        @php
                            $isReportsActive = request()->routeIs(['admin.analytics.*', 'admin.enrollment-tracking.*']);
                        @endphp
                        <span class="sidebar-label">Analytics</span>
                        <div class="nav-accordion-group">
                            <div class="nav-accordion-header {{ $isReportsActive ? 'open active-group' : '' }}" data-accordion="group-analytics">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i data-lucide="pie-chart" style="width:14px;height:14px;"></i>
                                    <span>Reports & Analytics</span>
                                </div>
                                <i data-lucide="chevron-right" class="chevron-icon"></i>
                            </div>
                            <div class="nav-accordion-content {{ $isReportsActive ? 'open' : '' }}" id="group-analytics">
                                <a href="{{ route('admin.analytics.index') }}" class="{{ (request()->routeIs('admin.analytics.index') || request()->routeIs('admin.analytics.room-expansion*') || request()->routeIs('admin.analytics.population') || request()->routeIs('admin.analytics.financial') || request()->routeIs('admin.analytics.sentiment') || request()->routeIs('admin.enrollment-tracking.*')) ? 'active' : '' }}"><i data-lucide="bar-chart-3"></i> <span>Analytics Dashboard</span></a>
                                <a href="{{ route('admin.analytics.enrollment-history') }}" class="{{ request()->routeIs('admin.analytics.enrollment-history*') ? 'active' : '' }}"><i data-lucide="database"></i> <span>Enrollment History & Models</span></a>
                                <a href="{{ route('admin.analytics.document-requests') }}" class="{{ request()->routeIs('admin.analytics.document-requests*') ? 'active' : '' }}"><i data-lucide="file-clock"></i> <span>Document Predictive Analytics</span></a>
                            </div>
                        </div>
                    @endif

                    {{-- Group 5: System & Security --}}
                    @if(Auth::user()->hasAdminPermission('system') || Auth::user()->hasAdminPermission('data_export'))
                        @php
                            $isSystemActive = request()->routeIs(['admin.audit-trails.*', 'admin.chatbot.*', 'admin.settings.*', 'admin.data-export.*']);
                        @endphp
                        <span class="sidebar-label">System & Security</span>
                        <div class="nav-accordion-group">
                            <div class="nav-accordion-header {{ $isSystemActive ? 'open active-group' : '' }}" data-accordion="group-system">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
                                    <span>System Oversight</span>
                                </div>
                                <i data-lucide="chevron-right" class="chevron-icon"></i>
                            </div>
                            <div class="nav-accordion-content {{ $isSystemActive ? 'open' : '' }}" id="group-system">
                                @if(Auth::user()->hasAdminPermission('system'))
                                    <a href="{{ route('admin.audit-trails.index') }}" class="{{ request()->routeIs('admin.audit-trails.*') ? 'active' : '' }}"><i data-lucide="shield"></i> <span>System Audit Trails</span></a>
                                    <a href="{{ route('admin.chatbot.index') }}" class="{{ request()->routeIs('admin.chatbot.*') ? 'active' : '' }}"><i data-lucide="bot"></i> <span>Chatbot Analytics & Logs</span></a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('data_export') || Auth::user()->hasAdminPermission('system'))
                                    <a href="{{ route('admin.data-export.index') }}" class="{{ request()->routeIs('admin.data-export.*') ? 'active' : '' }}"><i data-lucide="download-cloud"></i> <span>Data Export</span></a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('system'))
                                    <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs(['admin.settings.*', 'admin.account-settings.*']) ? 'active' : '' }}"><i data-lucide="settings"></i> <span>System Settings</span></a>
                                @endif
                            </div>
                        </div>
                    @endif
                @elseif(Auth::user()->isTeacher())
                    <span class="sidebar-label">Navigation</span>
                    <a href="{{ route('teacher.dashboard') }}" class="{{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><i data-lucide="layout-dashboard"></i> <span>Dashboard</span></a>
                    <a href="{{ route('teacher.profile.index') }}" class="{{ request()->routeIs('teacher.profile.*') ? 'active' : '' }}" data-tooltip="My Profile"><i data-lucide="user"></i> <span>My Profile</span></a>
                    <a href="{{ route('teacher.id-card') }}" class="{{ request()->routeIs('teacher.id-card') ? 'active' : '' }}" data-tooltip="View ID Card"><i data-lucide="id-card"></i> <span>View ID Card</span></a>
                    <span class="sidebar-label">Academics</span>
                    <a href="{{ route('teacher.schedule.index') }}" class="{{ request()->routeIs('teacher.schedule.*') ? 'active' : '' }}" data-tooltip="Teaching Schedule"><i data-lucide="calendar-days"></i> <span>Teaching Schedule</span></a>
                    <a href="{{ route('teacher.attendance.index') }}" class="{{ request()->routeIs('teacher.attendance.*') ? 'active' : '' }}" data-tooltip="Daily Attendance"><i data-lucide="calendar-check-2"></i> <span>Daily Attendance</span></a>
                    <a href="{{ route('teacher.grades.index') }}" class="{{ request()->routeIs('teacher.grades.*') ? 'active' : '' }}" data-tooltip="Grade Encoding"><i data-lucide="pen-tool"></i> <span>Grade Encoding</span></a>
                    <a href="{{ route('teacher.assignments.index') }}" class="{{ request()->routeIs('teacher.assignments.*') ? 'active' : '' }}" data-tooltip="Classrooms & Tasks"><i data-lucide="clipboard-list"></i> <span>Assignments</span></a>
                    <span class="sidebar-label">Communication</span>
                    <a href="{{ route('teacher.messages.index') }}" class="{{ request()->routeIs('teacher.messages.*') ? 'active' : '' }}" data-tooltip="Direct Messages" style="position:relative;">
                        <i data-lucide="message-square"></i> <span>Messages</span>
                        @php
                            $teacherUnread = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
                        @endphp
                        @if($teacherUnread > 0)
                            <span id="sidebarMsgBadgeTeacher" style="margin-left:auto;background:#cf0707;color:white;border-radius:20px;font-size:0.65rem;font-weight:800;padding:2px 7px;line-height:1.2;">{{ $teacherUnread > 99 ? '99+' : $teacherUnread }}</span>
                        @else
                            <span id="sidebarMsgBadgeTeacher" style="display:none;margin-left:auto;background:#cf0707;color:white;border-radius:20px;font-size:0.65rem;font-weight:800;padding:2px 7px;line-height:1.2;">0</span>
                        @endif
                    </a>
                    <span class="sidebar-label">Account & Security</span>
                    <a href="{{ route('teacher.settings.index') }}" class="{{ request()->routeIs('teacher.settings.*') ? 'active' : '' }}" data-tooltip="Settings & 2FA"><i data-lucide="shield-check"></i> <span>Settings & 2FA</span></a>
                @elseif(Auth::user()->isStudent())
                    <span class="sidebar-label">Navigation</span>
                    <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><i data-lucide="layout-dashboard"></i> <span>Dashboard</span></a>
                    <a href="{{ route('student.id-card') }}" class="{{ request()->routeIs('student.id-card') ? 'active' : '' }}" data-tooltip="View ID Card"><i data-lucide="id-card"></i> <span>View ID Card</span></a>
                    <span class="sidebar-label">Academics</span>
                    <a href="{{ route('student.attendance.index') }}" class="{{ request()->routeIs('student.attendance.*') ? 'active' : '' }}" data-tooltip="My Attendance"><i data-lucide="calendar-check-2"></i> <span>My Attendance</span></a>
                    <a href="{{ route('student.grades.index') }}" class="{{ request()->routeIs('student.grades.*') ? 'active' : '' }}" data-tooltip="My Grades"><i data-lucide="award"></i> <span>My Grades</span></a>
                    <a href="{{ route('student.schedule.index') }}" class="{{ request()->routeIs('student.schedule.*') ? 'active' : '' }}" data-tooltip="My Schedule"><i data-lucide="calendar-days"></i> <span>My Schedule</span></a>
                    <a href="{{ route('student.assignments.index') }}" class="{{ request()->routeIs('student.assignments.*') ? 'active' : '' }}" data-tooltip="Assignments"><i data-lucide="clipboard-list"></i> <span>Assignments</span></a>
                    <span class="sidebar-label">Services</span>
                    <a href="{{ route('student.documents.index') }}" class="{{ request()->routeIs('student.documents.*') ? 'active' : '' }}" data-tooltip="Document Requests"><i data-lucide="file-text"></i> <span>Document Requests</span></a>
                    <a href="{{ route('student.announcements.index') }}" class="{{ request()->routeIs('student.announcements.*') ? 'active' : '' }}" data-tooltip="Announcements"><i data-lucide="megaphone"></i> <span>Announcements</span></a>
                    <span class="sidebar-label">Account & Security</span>
                    <a href="{{ route('student.settings.index') }}" class="{{ request()->routeIs('student.settings.*') ? 'active' : '' }}" data-tooltip="Settings & 2FA"><i data-lucide="shield-check"></i> <span>Settings & 2FA</span></a>
                @elseif(Auth::user()->isParent())
                    <span class="sidebar-label">Navigation</span>
                    <a href="{{ route('parent.dashboard') }}" class="{{ request()->routeIs('parent.dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><i data-lucide="layout-dashboard"></i> <span>Dashboard</span></a>
                    <a href="{{ route('parent.profile.index') }}" class="{{ request()->routeIs('parent.profile.*') ? 'active' : '' }}" data-tooltip="My Profile"><i data-lucide="user"></i> <span>My Profile</span></a>
                    <span class="sidebar-label">Student Records</span>
                    <a href="{{ route('parent.attendance.index') }}" class="{{ request()->routeIs('parent.attendance.*') ? 'active' : '' }}" data-tooltip="Attendance Tracking"><i data-lucide="calendar-check-2"></i> <span>Attendance Tracking</span></a>
                    <a href="{{ route('parent.grades.index') }}" class="{{ request()->routeIs('parent.grades.*') ? 'active' : '' }}" data-tooltip="Academic Grades"><i data-lucide="award"></i> <span>Academic Grades</span></a>
                    <a href="{{ route('parent.payments.index') }}" class="{{ request()->routeIs('parent.payments.*') ? 'active' : '' }}" data-tooltip="Tuition & Billing"><i data-lucide="credit-card"></i> <span>Tuition & Billing</span></a>
                    <a href="{{ route('parent.documents.index') }}" class="{{ request()->routeIs('parent.documents.*') ? 'active' : '' }}" data-tooltip="Document Requests"><i data-lucide="file-text"></i> <span>Document Requests</span></a>
                    <span class="sidebar-label">Communication</span>
                    <a href="{{ route('parent.announcements.index') }}" class="{{ request()->routeIs('parent.announcements.*') ? 'active' : '' }}" data-tooltip="Announcements"><i data-lucide="megaphone"></i> <span>Announcements</span></a>
                    <a href="{{ route('parent.messages.index') }}" class="{{ request()->routeIs('parent.messages.*') ? 'active' : '' }}" data-tooltip="Direct Messages" style="position:relative;">
                        <i data-lucide="message-square"></i> <span>Direct Messages</span>
                        @php
                            $parentUnread = \App\Models\Message::where('receiver_id', Auth::id())->where('is_read', false)->count();
                        @endphp
                        @if($parentUnread > 0)
                            <span id="sidebarMsgBadgeParent" style="margin-left:auto;background:#cf0707;color:white;border-radius:20px;font-size:0.65rem;font-weight:800;padding:2px 7px;line-height:1.2;">{{ $parentUnread > 99 ? '99+' : $parentUnread }}</span>
                        @else
                            <span id="sidebarMsgBadgeParent" style="display:none;margin-left:auto;background:#cf0707;color:white;border-radius:20px;font-size:0.65rem;font-weight:800;padding:2px 7px;line-height:1.2;">0</span>
                        @endif
                    </a>
                    <a href="{{ route('parent.feedback.index') }}" class="{{ request()->routeIs('parent.feedback.*') ? 'active' : '' }}" data-tooltip="Feedback & Support"><i data-lucide="thumbs-up"></i> <span>Feedback & Support</span></a>
                    <span class="sidebar-label">Account & Security</span>
                    <a href="{{ route('parent.settings.index') }}" class="{{ request()->routeIs('parent.settings.*') ? 'active' : '' }}" data-tooltip="Settings & 2FA"><i data-lucide="shield-check"></i> <span>Settings & 2FA</span></a>
                @endif
            </nav>

            <div class="sidebar-art"></div>
        </aside>

        <div class="main-content">
            <main class="page-content">
                <div class="dashboard-content-shell">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <footer class="dashboard-footer" style="gap: 12px; flex-wrap: wrap; padding: 4px 14px; text-align: center;">
        <span>&copy; {{ date('Y') }} Christ Centered Academy Lipa City Inc. All rights reserved.</span>
        <span style="opacity: 0.6;">&bull;</span>
        <a href="{{ route('terms') }}" target="_blank" style="color: #ffde1b; text-decoration: none; font-weight: 700;">Terms of Use</a>
        <span style="opacity: 0.6;">&bull;</span>
        <a href="{{ route('privacy') }}" target="_blank" style="color: #ffde1b; text-decoration: none; font-weight: 700;">Privacy Notice</a>
    </footer>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();

        // Notification popover toggle
        const bellBtn = document.getElementById('notification-bell-btn');
        const notificationDropdown = document.getElementById('notification-dropdown');
        const userProfileBtn = document.getElementById('user-profile-btn');
        const userProfileDropdown = document.getElementById('user-profile-dropdown');

        if (bellBtn && notificationDropdown) {
            bellBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (userProfileDropdown) {
                    userProfileDropdown.classList.remove('open');
                    if (userProfileBtn) userProfileBtn.setAttribute('aria-expanded', 'false');
                }
                const isOpen = notificationDropdown.classList.toggle('open');
                bellBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!notificationDropdown.contains(e.target) && e.target !== bellBtn && !bellBtn.contains(e.target)) {
                    notificationDropdown.classList.remove('open');
                    bellBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && notificationDropdown.classList.contains('open')) {
                    notificationDropdown.classList.remove('open');
                    bellBtn.setAttribute('aria-expanded', 'false');
                    bellBtn.focus();
                }
            });

            window.handleDropdownNotifClick = function(event, id) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (csrfToken && id) {
                    try {
                        fetch('/api/notifications/' + encodeURIComponent(id) + '/mark-read', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            },
                            keepalive: true
                        }).catch(() => {});
                    } catch (e) {}
                }
            };

            // 30-Second Live Polling for System Notifications (only when active tab)
            setInterval(async () => {
                if (document.hidden) return;
                try {
                    const res = await fetch('{{ route("api.notifications.poll") }}');
                    if (res.ok) {
                        const data = await res.json();
                        const badge = document.getElementById('topbar-notif-badge');
                        const headerCount = document.getElementById('topbar-notif-header-count');
                        if (badge) {
                            if (data.unread_count > 0) {
                                badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                                badge.style.display = 'inline-flex';
                                if (headerCount) {
                                    headerCount.textContent = data.unread_count + ' New';
                                    headerCount.style.display = 'inline-block';
                                }
                            } else {
                                badge.style.display = 'none';
                                if (headerCount) headerCount.style.display = 'none';
                            }
                        }
                    }
                } catch (err) {}
            }, 30000);
        }

        // User Profile Popover toggle
        if (userProfileBtn && userProfileDropdown) {
            userProfileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (notificationDropdown) {
                    notificationDropdown.classList.remove('open');
                    if (bellBtn) bellBtn.setAttribute('aria-expanded', 'false');
                }
                const isOpen = userProfileDropdown.classList.toggle('open');
                userProfileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!userProfileDropdown.contains(e.target) && e.target !== userProfileBtn && !userProfileBtn.contains(e.target)) {
                    userProfileDropdown.classList.remove('open');
                    userProfileBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && userProfileDropdown.classList.contains('open')) {
                    userProfileDropdown.classList.remove('open');
                    userProfileBtn.setAttribute('aria-expanded', 'false');
                    userProfileBtn.focus();
                }
            });
        }
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const mobileToggleBtn = document.getElementById('mobile-toggle-btn');
        const sidebarOverlay = document.getElementById('sidebar-overlay');

        if (sidebar && sidebarOverlay) {
            const toggleMobile = () => {
                sidebar.classList.toggle('open');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
            };

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', () => {
                    if (window.innerWidth >= 993) {
                        const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                        localStorage.setItem('sidebar-collapsed', isCollapsed ? 'true' : 'false');
                    } else {
                        toggleMobile();
                    }
                });
            }

            if (mobileToggleBtn) {
                mobileToggleBtn.addEventListener('click', toggleMobile);
            }

            sidebarOverlay.addEventListener('click', () => {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            });

            sidebar.querySelectorAll('.sidebar-nav a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 992) {
                        sidebar.classList.remove('open');
                        sidebarOverlay.classList.remove('active');
                        document.body.style.overflow = '';
                    }
                });
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            // Sidebar Accordion Handler
            const accordionHeaders = document.querySelectorAll('.nav-accordion-header, .nav-sub-header');
            accordionHeaders.forEach(header => {
                header.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const targetId = header.getAttribute('data-accordion');
                    const targetContent = document.getElementById(targetId);

                    if (targetContent) {
                        const isOpen = header.classList.contains('open');
                        
                        // Toggle header and content
                        header.classList.toggle('open', !isOpen);
                        targetContent.classList.toggle('open', !isOpen);
                    }
                });
            });

            const loader = document.getElementById('global-loader');
            if (loader) {
                setTimeout(() => loader.classList.remove('active'), 200);
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const offlineBanner = document.getElementById('offline-banner');
            const updateOfflineBanner = () => {
                if (!offlineBanner) return;

                const isOffline = !navigator.onLine;
                offlineBanner.hidden = !isOffline;
                offlineBanner.setAttribute('aria-hidden', isOffline ? 'false' : 'true');
            };

            updateOfflineBanner();
            window.addEventListener('offline', updateOfflineBanner);
            window.addEventListener('online', updateOfflineBanner);

            const loader = document.getElementById('global-loader');
            if (loader) {
                let loaderTimeout = null;

                const showLoader = () => {
                    loader.classList.add('active');
                    // Safety auto-dismiss after 5 seconds for downloads, exports, or slow connections
                    if (loaderTimeout) clearTimeout(loaderTimeout);
                    loaderTimeout = setTimeout(() => {
                        loader.classList.remove('active');
                    }, 5000);
                };

                document.querySelectorAll('form').forEach(form => {
                    form.addEventListener('submit', () => {
                        if (form.getAttribute('target') !== '_blank' && form.getAttribute('id') !== 'logout-form' && form.checkValidity()) {
                            showLoader();
                        }
                    });
                });

                window.addEventListener('beforeunload', () => {
                    showLoader();
                });

                // Dismiss loader on click to prevent interface locking
                loader.addEventListener('click', () => {
                    loader.classList.remove('active');
                    if (loaderTimeout) clearTimeout(loaderTimeout);
                });
            }

            // Modernized e-CCA logout confirmation modal
            let isDashboardLoggingOut = false;
            const logoutBtn = document.getElementById('logout-btn');
            const logoutForm = document.getElementById('logout-form');

            if (logoutBtn && logoutForm && !logoutBtn.dataset.bound) {
                logoutBtn.dataset.bound = 'true';
                logoutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (isDashboardLoggingOut) return;
                    if (typeof window.ccaConfirmLogout === 'function') {
                        window.ccaConfirmLogout(logoutForm);
                    } else if (confirm('Are you sure you want to log out?')) {
                        isDashboardLoggingOut = true;
                        logoutBtn.disabled = true;
                        logoutForm.submit();
                    }
                });
            }

            // Global Debounced Auto-Search for data-auto-search inputs
            let autoSearchTimer = null;
            document.querySelectorAll('input[data-auto-search="true"]').forEach((input) => {
                input.addEventListener('input', function() {
                    clearTimeout(autoSearchTimer);
                    const form = this.form;
                    if (!form) return;
                    const inputName = this.name || 'search';
                    autoSearchTimer = setTimeout(() => {
                        try {
                            sessionStorage.setItem('cca_auto_search_active', inputName);
                        } catch (e) {}
                        form.submit();
                    }, 500);
                });
            });

            // Restore focus and cursor position after auto-search reload
            try {
                const activeSearchField = sessionStorage.getItem('cca_auto_search_active');
                if (activeSearchField) {
                    sessionStorage.removeItem('cca_auto_search_active');
                    const targetInput = document.querySelector('input[data-auto-search="true"][name="' + activeSearchField + '"]') || document.querySelector('input[data-auto-search="true"]');
                    if (targetInput) {
                        targetInput.focus({ preventScroll: true });
                        const len = targetInput.value.length;
                        targetInput.setSelectionRange(len, len);
                    }
                }
            } catch (e) {}
        });
    </script>
    @if(Auth::check())
        @include('partials.portal-bottom-nav')
        @include('partials.inactivity-modal')
        @include('partials.portal-tutorial-popup')
    @endif
    @if(!Auth::check() || !Auth::user()->isAdmin())
        @include('partials.chatbot')
    @endif
    @include('admin.chatbot.livechat-listener')
    @stack('scripts')
</body>
</html>
