@extends('layouts.app')

@section('title', $activePortal ? ucfirst($activePortal) . ' Portal Login — Christ Centered Academy' : 'Access Portal Selection — Christ Centered Academy')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@php
    // Theme configuration based on active portal
    $portalConfigs = [
        'student' => [
            'key'          => 'student',
            'name'         => 'Student',
            'role_label'   => 'STUDENT',
            'title'        => 'Student Portal',
            'login_title'  => 'Student Portal Login',
            'subtitle'     => 'Access official SF9 report cards, grades, assignments, schedules, and tuition ledger.',
            'tag'          => 'STUDENT ACCESS',
            'color'        => '#07095a',
            'color_light'  => '#143a91',
            'color_bg'     => '#eff6ff',
            'color_accent' => '#ffde1b',
            'btn_bg'       => '#07095a',
            'btn_text'     => '#ffffff',
            'btn_icon'     => '#ffde1b',
            'icon'         => 'graduation-cap',
            'placeholder'  => 'e.g. 2024-0001',
        ],
        'parent' => [
            'key'          => 'parent',
            'name'         => 'Parents',
            'role_label'   => 'PARENT',
            'title'        => 'Parents Portal',
            'login_title'  => 'Parents Portal Login',
            'subtitle'     => 'Monitor your child’s academic progress, attendance records, advisories, and billing statements.',
            'tag'          => 'PARENT & GUARDIAN',
            'color'        => '#b45309',
            'color_light'  => '#d97706',
            'color_bg'     => '#fffbeb',
            'color_accent' => '#ffde1b',
            'btn_bg'       => '#ffde1b',
            'btn_text'     => '#07095a',
            'btn_icon'     => '#07095a',
            'icon'         => 'users',
            'placeholder'  => 'Enter Parent Email or Username',
        ],
        'teacher' => [
            'key'          => 'teacher',
            'name'         => 'Faculty',
            'role_label'   => 'FACULTY',
            'title'        => 'Faculty Portal',
            'login_title'  => 'Faculty Portal Login',
            'subtitle'     => 'Manage student grading sheets, assignment submissions, class rosters, and advisories.',
            'tag'          => 'FACULTY & TEACHER',
            'color'        => '#143a91',
            'color_light'  => '#1e40af',
            'color_bg'     => '#eff6ff',
            'color_accent' => '#ffde1b',
            'btn_bg'       => '#143a91',
            'btn_text'     => '#ffffff',
            'btn_icon'     => '#ffffff',
            'icon'         => 'book-open',
            'placeholder'  => 'Enter Faculty Email or Username',
        ],
        'admin' => [
            'key'          => 'admin',
            'name'         => 'Admin',
            'role_label'   => 'ADMINISTRATOR',
            'title'        => 'Admin Portal',
            'login_title'  => 'Admin Portal Login',
            'subtitle'     => 'Authorized institutional management, enrollment, financial records, CMS, and audit logs.',
            'tag'          => 'INSTITUTIONAL ADMIN',
            'color'        => '#cf0707',
            'color_light'  => '#dc2626',
            'color_bg'     => '#fef2f2',
            'color_accent' => '#ffde1b',
            'btn_bg'       => '#cf0707',
            'btn_text'     => '#ffffff',
            'btn_icon'     => '#ffffff',
            'icon'         => 'shield-check',
            'placeholder'  => 'Enter Admin Email or Username',
        ],
    ];

    $config = $activePortal ? ($portalConfigs[$activePortal] ?? null) : null;
@endphp

<style>
    /* ============================================================
       CCA MODERNIZED PORTAL STYLING (Blue, Red, Yellow Palette)
       ============================================================ */
    .portal-gateway-root {
        position: relative;
        min-height: 100vh;
        background: #f8fafc;
        padding-top: calc(var(--navbar-height, 80px) + 2rem);
        padding-bottom: 3.5rem;
        padding-left: 1.5rem;
        padding-right: 1.5rem;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: center;
        overflow-x: hidden;
    }

    /* Ambient Dynamic Mesh Glows (Landing Page Sync) */
    .portal-ambient-glow {
        position: absolute;
        width: 500px;
        height: 500px;
        border-radius: 50%;
        filter: blur(120px);
        opacity: 0.12;
        pointer-events: none;
        z-index: 1;
    }
    .glow-blue {
        top: -100px;
        left: -100px;
        background: radial-gradient(circle, #07095a, #143a91);
    }
    .glow-yellow {
        bottom: -100px;
        right: -100px;
        background: radial-gradient(circle, #ffde1b, #f59e0b);
    }
    .glow-red {
        top: 40%;
        right: 15%;
        width: 380px;
        height: 380px;
        background: radial-gradient(circle, #cf0707, #991b1b);
        opacity: 0.08;
    }

    .portal-content-container {
        position: relative;
        z-index: 2;
        max-width: 1240px;
        width: 100%;
        margin: 0 auto;
    }

    /* Modern Pill Badge (Same as Landing Page) */
    .portal-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid rgba(7, 9, 90, 0.12);
        padding: 6px 16px;
        border-radius: 9999px;
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.05);
        margin-bottom: 1rem;
    }
    .portal-hero-badge .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #cf0707;
        box-shadow: 0 0 0 0 rgba(207, 7, 7, 0.7);
        animation: portalPulse 2s infinite;
    }
    @keyframes portalPulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(207, 7, 7, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(207, 7, 7, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(207, 7, 7, 0); }
    }

    /* Shared Tri-Color Accent Line */
    .portal-tri-line {
        width: 80px;
        height: 4px;
        background: linear-gradient(90deg, #07095a 0%, #143a91 40%, #ffde1b 75%, #cf0707 100%);
        border-radius: 4px;
        margin: 0.85rem auto 1.25rem auto;
    }
    .portal-tri-line.left-align {
        margin-left: 0;
        margin-right: 0;
    }

    /* Back & Home Nav Buttons (Student Portal Standard) */
    .portal-nav-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 2rem;
    }
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        white-space: nowrap;
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }
    .portal-back-btn:hover i {
        color: #ffde1b !important;
    }

    /* ============================================================
       VIEW A: PORTAL SELECTION SCREEN (4 CARDS)
       ============================================================ */
    .selector-hero-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin: 0 auto 3rem auto;
        width: 100%;
        max-width: 800px;
    }
    .selector-hero-header .portal-hero-badge {
        margin-left: auto;
        margin-right: auto;
    }
    .portal-hero-kicker {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #64748b;
        margin-top: 0.75rem;
        margin-bottom: 0.35rem;
    }
    .selector-hero-header h1 {
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.85rem, 3.2vw, 2.75rem);
        font-weight: 900;
        color: #07095a;
        letter-spacing: -0.02em;
        margin: 0 0 0.5rem 0;
        line-height: 1.2;
    }
    .selector-hero-header p {
        font-size: clamp(0.95rem, 1.3vw, 1.12rem);
        color: #64748b;
        max-width: 680px;
        margin: 0 auto;
        line-height: 1.5;
    }

    .portal-selection-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: clamp(1rem, 2vw, 1.75rem);
        margin-bottom: 3.5rem;
    }

    .portal-selection-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1.5px solid #e2e8f0;
        padding: 2.25rem 1.4rem 1.85rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        box-shadow: 0 8px 26px rgba(7, 9, 90, 0.05);
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        position: relative;
        overflow: hidden;
    }
    .portal-selection-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4.5px;
        background: #e2e8f0;
        transition: all 0.3s ease;
    }
    .portal-selection-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(7, 9, 90, 0.12);
        border-color: rgba(7, 9, 90, 0.18);
    }

    /* Role Specific Accent Borders */
    .card-student::before { background: #07095a; }
    .card-parent::before { background: #f59e0b; }
    .card-teacher::before { background: #143a91; }
    .card-admin::before { background: #cf0707; }

    .card-icon-container {
        width: 76px;
        height: 76px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.25rem;
        transition: transform 0.3s ease;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        background: #ffffff;
    }
    .portal-selection-card:hover .card-icon-container {
        transform: scale(1.08) translateY(-2px);
    }
    .icon-student { border: 1.5px solid #cbd5e1; color: #07095a; }
    .icon-parent { border: 1.5px solid #fef08a; color: #b45309; }
    .icon-teacher { border: 1.5px solid #dbeafe; color: #143a91; }
    .icon-admin { border: 1.5px solid #fecaca; color: #cf0707; }

    .card-role-tag {
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 4px 14px;
        border-radius: 9999px;
        margin-bottom: 0.75rem;
        display: inline-block;
    }
    .tag-student { background: #eff6ff; color: #07095a; border: 1px solid #bfdbfe; }
    .tag-parent { background: #fffbeb; color: #b45309; border: 1px solid #fde047; }
    .tag-teacher { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
    .tag-admin { background: #fef2f2; color: #cf0707; border: 1px solid #fecaca; }

    .card-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.45rem;
        font-weight: 900;
        color: #07095a;
        margin: 0 0 0.65rem 0;
    }
    .card-desc {
        font-size: 0.85rem;
        color: #64748b;
        line-height: 1.55;
        margin: 0 0 1.65rem 0;
        flex: 1;
        max-width: 270px;
    }

    .portal-action-btn {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0.9rem 1.4rem;
        border-radius: 9999px;
        font-size: 0.92rem;
        font-weight: 800;
        text-decoration: none;
        transition: all 0.25s ease;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.08);
    }
    .portal-action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(7, 9, 90, 0.18);
    }
    .btn-student { background: #07095a; color: #ffffff; }
    .btn-student:hover { background: #143a91; color: #ffde1b; }
    .btn-parent { background: #ffde1b; color: #07095a; font-weight: 900; }
    .btn-parent:hover { background: #facc15; }
    .btn-teacher { background: #0b3aa8; color: #ffffff; }
    .btn-teacher:hover { background: #07095a; color: #ffffff; }
    .btn-admin { background: #cf0707; color: #ffffff; }
    .btn-admin:hover { background: #b91c1c; }

    /* Bottom Trust Badges */
    .portal-trust-strip {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        padding: 1.25rem 2rem;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.03);
    }
    .trust-badge-item {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .trust-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #eff6ff;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .trust-text-box h5 {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 0.9rem;
        font-weight: 800;
        color: #07095a;
    }
    .trust-text-box p {
        margin: 0;
        font-size: 0.75rem;
        color: #64748b;
    }

    /* ============================================================
       VIEW B: ROLE SPECIFIC LOGIN SCREEN (2-COLUMN MODERN)
       ============================================================ */
    .portal-login-split-grid {
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        gap: clamp(2rem, 4vw, 4.5rem);
        align-items: center;
    }

    /* Left Side Branding & Quick Switcher */
    .login-brand-pane {
        padding-right: 1rem;
    }
    .login-school-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 1.75rem;
    }
    .login-school-logo {
        width: 64px;
        height: 64px;
        object-fit: contain;
        filter: drop-shadow(0 4px 10px rgba(7, 9, 90, 0.1));
    }
    .login-school-text h3 {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.2rem;
        font-weight: 900;
        color: #07095a;
        line-height: 1.2;
    }
    .login-school-text p {
        margin: 0;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        color: #143a91;
    }

    .login-welcome-title {
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.85rem, 2.6vw, 2.6rem);
        font-weight: 900;
        color: #07095a;
        line-height: 1.15;
        letter-spacing: -0.02em;
        margin: 0 0 0.65rem 0;
    }
    .login-welcome-title span.role-highlight {
        display: inline-block;
        color: {{ $config ? $config['color'] : '#07095a' }};
        text-shadow: 0 2px 12px rgba(7, 9, 90, 0.08);
    }
    .login-welcome-desc {
        font-size: 0.95rem;
        color: #475569;
        line-height: 1.55;
        margin-bottom: 1.5rem;
        max-width: 500px;
    }



    /* Right Side Login Form Card */
    .login-form-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1.5px solid #e2e8f0;
        padding: clamp(2rem, 3.5vw, 3rem);
        box-shadow: 0 20px 50px rgba(7, 9, 90, 0.08);
        position: relative;
        overflow: hidden;
    }
    .login-form-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, #07095a 0%, #143a91 40%, #ffde1b 75%, #cf0707 100%);
    }

    .form-header-box {
        text-align: center;
        margin-bottom: 2rem;
    }
    .form-role-circle-badge {
        width: 76px;
        height: 76px;
        border-radius: 22px;
        margin: 0 auto 1.25rem auto;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.08);
    }
    .form-header-box h2 {
        font-family: 'Outfit', sans-serif;
        font-size: 1.65rem;
        font-weight: 900;
        color: #07095a;
        margin: 0 0 0.35rem 0;
    }
    .form-header-box p {
        font-size: 0.88rem;
        color: #64748b;
        margin: 0;
    }

    /* Form Alert */
    .portal-alert-error {
        background: #fef2f2;
        border: 1.5px solid #fca5a5;
        border-left: 4px solid #cf0707;
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 0.85rem;
        color: #991b1b;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    /* Form Fields */
    .form-field-group {
        margin-bottom: 1.35rem;
    }
    .form-field-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        margin-bottom: 0.5rem;
    }
    .input-wrapper-relative {
        position: relative;
        display: flex;
        align-items: center;
    }
    .input-icon-lead {
        position: absolute;
        left: 14px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        transition: color 0.2s ease;
    }
    .modern-form-input {
        width: 100%;
        padding: 0.85rem 1rem 0.85rem 44px;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        font-size: 0.95rem;
        color: #0f172a;
        background: #ffffff;
        transition: all 0.2s ease;
        outline: none;
        font-family: inherit;
    }
    .modern-form-input:focus {
        border-color: #07095a;
        box-shadow: 0 0 0 4px rgba(7, 9, 90, 0.1);
    }
    .modern-form-input:focus + .input-icon-lead {
        color: #07095a;
    }
    .password-toggle-btn {
        position: absolute;
        right: 12px;
        background: transparent;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: color 0.2s ease;
    }
    .password-toggle-btn:hover {
        color: #07095a;
        background: rgba(7, 9, 90, 0.05);
    }

    .form-aux-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.75rem;
        font-size: 0.85rem;
    }
    .remember-control {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #475569;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
    }
    .remember-control input[type="checkbox"] {
        width: 16px;
        height: 16px;
        accent-color: #07095a;
        border-radius: 4px;
        cursor: pointer;
    }
    .forgot-link {
        color: #143a91;
        font-weight: 700;
        text-decoration: none;
        transition: color 0.2s ease;
    }
    .forgot-link:hover {
        color: #cf0707;
        text-decoration: underline;
    }

    /* Terms & Privacy Consent Checkbox */
    .terms-consent-row {
        margin-top: -0.75rem;
        margin-bottom: 1.35rem;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    }
    .terms-consent-row:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }
    .terms-consent-row.has-error {
        border-color: #fca5a5;
        background: #fef2f2;
    }
    .terms-consent-control {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        user-select: none;
    }
    .terms-consent-control input[type="checkbox"] {
        width: 17px;
        height: 17px;
        margin-top: 2px;
        border-radius: 4px;
        cursor: pointer;
        flex-shrink: 0;
    }
    .terms-consent-text {
        font-size: 0.82rem;
        color: #475569;
        line-height: 1.45;
    }
    .terms-consent-text a {
        font-weight: 700;
        text-decoration: underline;
        transition: color 0.15s ease;
    }

    .btn-login-submit {
        width: 100%;
        padding: 0.95rem 1.5rem;
        border-radius: 9999px;
        border: none;
        font-size: 0.95rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.25s ease;
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.15);
    }
    .btn-login-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(7, 9, 90, 0.22);
    }

    .login-help-footer {
        text-align: center;
        margin-top: 1.75rem;
        font-size: 0.82rem;
        color: #64748b;
        line-height: 1.6;
    }
    .login-help-footer a {
        color: #07095a;
        font-weight: 800;
        text-decoration: none;
    }
    .login-help-footer a:hover {
        text-decoration: underline;
    }

    /* ============================================================
       RESPONSIVE BREAKPOINTS & MOBILE CAROUSEL
       ============================================================ */
    .portal-carousel-indicator {
        display: none;
    }

    @media (max-width: 1024px) {
        .portal-selection-grid {
            grid-template-columns: repeat(2, 1fr);
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        .portal-trust-strip {
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }
        .portal-login-split-grid {
            grid-template-columns: 1fr;
            gap: 2.5rem;
            max-width: 580px;
            margin: 0 auto;
        }
        .login-brand-pane {
            text-align: center;
            padding-right: 0;
        }
        .login-school-brand {
            justify-content: center;
        }
        .portal-tri-line.left-align {
            margin-left: auto;
            margin-right: auto;
        }
        .login-welcome-desc {
            margin-left: auto;
            margin-right: auto;
        }
    }

    @media (max-width: 768px) {
        .portal-gateway-root {
            padding-left: 1rem;
            padding-right: 1rem;
            padding-top: calc(var(--navbar-height, 70px) + 1.25rem);
            padding-bottom: 2.5rem;
        }
        .selector-hero-header {
            margin-bottom: 1.75rem;
            padding: 0 0.5rem;
        }
        .portal-hero-badge {
            margin-bottom: 0.65rem;
            padding: 5px 14px;
            font-size: 0.74rem;
        }
        .portal-hero-kicker {
            font-size: 0.7rem;
            letter-spacing: 0.12em;
            margin-top: 0.5rem;
            margin-bottom: 0.35rem;
        }
        .selector-hero-header h1 {
            font-size: 1.95rem;
            line-height: 1.18;
            margin: 0 0 0.65rem 0;
        }
        .selector-hero-header p {
            font-size: 0.88rem;
            line-height: 1.5;
            max-width: 320px;
            margin: 0 auto;
        }
        .portal-tri-line {
            width: 70px;
            height: 3.5px;
            margin: 0.85rem auto 0 auto;
        }

        /* Mobile Horizontal Swipeable Peek Carousel */
        .portal-selection-grid {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            gap: 16px;
            padding: 12px max(16px, calc(50% - 142px)) 24px max(16px, calc(50% - 142px));
            margin-left: -1rem;
            margin-right: -1rem;
            width: calc(100% + 2rem);
            margin-bottom: 0.5rem;
        }
        .portal-selection-grid::-webkit-scrollbar {
            display: none;
        }

        .portal-selection-card {
            flex: 0 0 284px;
            width: 284px;
            max-width: calc(100vw - 52px);
            scroll-snap-align: center;
            scroll-snap-stop: always;
            border-radius: 26px;
            padding: 2.1rem 1.4rem 1.75rem;
            box-shadow: 0 12px 30px rgba(7, 9, 90, 0.08);
            border: 1.5px solid #e2e8f0;
        }
        .portal-selection-card:hover {
            transform: none; /* Disable lift on touch */
        }

        /* Bottom Carousel Indicator */
        .portal-carousel-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 0.25rem;
            margin-bottom: 2.5rem;
        }
        .carousel-dots-wrap {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .carousel-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #cbd5e1;
            cursor: pointer;
            transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .carousel-dot.active {
            width: 22px;
            height: 5px;
            border-radius: 999px;
            background: #07095a;
        }
        .carousel-hint-text {
            font-size: 0.74rem;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 0.01em;
            user-select: none;
        }

        .portal-trust-strip {
            grid-template-columns: 1fr;
            gap: 1rem;
            padding: 1.25rem;
        }
        .login-form-card {
            padding: 1.75rem 1.25rem;
        }
    }
</style>

<div class="portal-gateway-root">
    {{-- Ambient Decorative Glows --}}
    <div class="portal-ambient-glow glow-blue"></div>
    <div class="portal-ambient-glow glow-yellow"></div>
    <div class="portal-ambient-glow glow-red"></div>

    <div class="portal-content-container">

        @if(!$activePortal || !$config)
            {{-- =========================================================
               VIEW A: MODERNIZED PORTAL SELECTION (4 ROLES)
               ========================================================= --}}
            <div class="selector-hero-header">
                <div class="portal-hero-badge">
                    <span class="pulse-dot"></span>
                    <i data-lucide="shield-check" style="width: 15px; height: 15px; color: #cf0707;"></i>
                    <span>CCA SECURE ACCESS</span>
                </div>
                <div class="portal-hero-kicker">WELCOME TO YOUR CAMPUS</div>
                <h1>Select Your Access Portal</h1>
                <p>Choose your authorized role to securely access the Academy's academic and administrative systems.</p>
                <div class="portal-tri-line"></div>
            </div>

            {{-- 4 Portal Cards (Desktop Grid / Mobile Peek Carousel) --}}
            <div class="portal-selection-grid" id="portalSelectionCarousel">
                {{-- 1. Faculty Portal --}}
                <div class="portal-selection-card card-teacher" data-portal="teacher">
                    <div class="card-icon-container icon-teacher">
                        <i data-lucide="book-open" style="width: 38px; height: 38px;"></i>
                    </div>
                    <span class="card-role-tag tag-teacher">Faculty &amp; Teachers</span>
                    <h3 class="card-title">Faculty Portal</h3>
                    <p class="card-desc">
                        Submit grades, manage assignment dropboxes, review class rosters, and publish academic notices.
                    </p>
                    <a href="{{ url('/login/teacher') }}" class="portal-action-btn btn-teacher">
                        <span>Enter Faculty Portal</span>
                        <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                    </a>
                </div>

                {{-- 2. Student Portal --}}
                <div class="portal-selection-card card-student" data-portal="student">
                    <div class="card-icon-container icon-student">
                        <i data-lucide="graduation-cap" style="width: 38px; height: 38px;"></i>
                    </div>
                    <span class="card-role-tag tag-student">Students</span>
                    <h3 class="card-title">Student Portal</h3>
                    <p class="card-desc">
                        View subjects, download learning modules, track quarterly grades, and submit assignments.
                    </p>
                    <a href="{{ url('/login/student') }}" class="portal-action-btn btn-student">
                        <span>Enter Student Portal</span>
                        <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                    </a>
                </div>

                {{-- 3. Parents Portal --}}
                <div class="portal-selection-card card-parent" data-portal="parent">
                    <div class="card-icon-container icon-parent">
                        <i data-lucide="users" style="width: 38px; height: 38px;"></i>
                    </div>
                    <span class="card-role-tag tag-parent">Parents &amp; Guardians</span>
                    <h3 class="card-title">Parents Portal</h3>
                    <p class="card-desc">
                        Check student progress, track billing and payments, and communicate directly with teachers.
                    </p>
                    <a href="{{ url('/login/parent') }}" class="portal-action-btn btn-parent">
                        <span>Enter Parents Portal</span>
                        <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                    </a>
                </div>

                {{-- 4. Admin Portal --}}
                <div class="portal-selection-card card-admin" data-portal="admin">
                    <div class="card-icon-container icon-admin">
                        <i data-lucide="shield-check" style="width: 38px; height: 38px;"></i>
                    </div>
                    <span class="card-role-tag tag-admin">Institutional Admin</span>
                    <h3 class="card-title">Admin Portal</h3>
                    <p class="card-desc">
                        Manage admissions, configure academic schedules, process tuition billing, and audit system logs.
                    </p>
                    <a href="{{ url('/login/admin') }}" class="portal-action-btn btn-admin">
                        <span>Enter Admin Portal</span>
                        <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                    </a>
                </div>
            </div>

            {{-- Mobile Carousel Indicator --}}
            <div class="portal-carousel-indicator" id="portalCarouselIndicator">
                <div class="carousel-dots-wrap" id="carouselDots">
                    <span class="carousel-dot active" data-index="0" aria-label="Faculty Portal"></span>
                    <span class="carousel-dot" data-index="1" aria-label="Student Portal"></span>
                    <span class="carousel-dot" data-index="2" aria-label="Parents Portal"></span>
                    <span class="carousel-dot" data-index="3" aria-label="Admin Portal"></span>
                </div>
                <span class="carousel-hint-text">Swipe to explore portals</span>
            </div>

            {{-- Bottom Trust Feature Strip --}}
            <div class="portal-trust-strip">
                <div class="trust-badge-item">
                    <div class="trust-icon-box">
                        <i data-lucide="lock" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="trust-text-box">
                        <h5>256-Bit SSL Protection</h5>
                        <p>Encrypted multi-portal sessions</p>
                    </div>
                </div>

                <div class="trust-badge-item">
                    <div class="trust-icon-box">
                        <i data-lucide="file-check" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="trust-text-box">
                        <h5>DepEd Form 138 (SF9)</h5>
                        <p>Certified progress records</p>
                    </div>
                </div>

                <div class="trust-badge-item">
                    <div class="trust-icon-box">
                        <i data-lucide="smartphone" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="trust-text-box">
                        <h5>Mobile &amp; Web Synced</h5>
                        <p>Access records on any screen</p>
                    </div>
                </div>

                <div class="trust-badge-item">
                    <div class="trust-icon-box">
                        <i data-lucide="headphones" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="trust-text-box">
                        <h5>IT Helpdesk Desk</h5>
                        <p>Active support during office hours</p>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 1.75rem; font-size: 0.82rem; color: #64748b;">
                By using Christ-Centered Academy digital portals, you acknowledge and agree to our
                <a href="{{ route('terms') }}" target="_blank" style="color: #07095a; font-weight: 700; text-decoration: underline;">Terms of Use</a>
                and
                <a href="{{ route('privacy') }}" target="_blank" style="color: #07095a; font-weight: 700; text-decoration: underline;">Privacy Notice</a>
                under R.A. 10173.
            </div>

        @else
            {{-- =========================================================
               VIEW B: ROLE SPECIFIC LOGIN SCREEN (Images 2-5)
               ========================================================= --}}
            <div class="portal-nav-bar">
                <a href="{{ url('/login') }}" class="portal-back-btn" title="Back to Portal Selection">
                    <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                    <span>Back to Portal Selection</span>
                </a>
            </div>

            <div class="portal-login-split-grid">
                {{-- Left Brand & Quick Switcher Side --}}
                <div class="login-brand-pane">
                    <div class="login-school-brand">
                        <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="login-school-logo">
                        <div class="login-school-text">
                            <h3>CHRIST CENTERED ACADEMY</h3>
                            <p>FAITH • EXCELLENCE • SERVICE</p>
                        </div>
                    </div>

                    <div class="portal-hero-badge" style="background: {{ $config['color_bg'] }}; border-color: {{ $config['color'] }};">
                        <span class="pulse-dot" style="background: {{ $config['color'] }};"></span>
                        <i data-lucide="{{ $config['icon'] }}" style="width: 14px; height: 14px; color: {{ $config['color'] }};"></i>
                        <span style="color: {{ $config['color'] }};">{{ $config['tag'] }}</span>
                    </div>

                    <h1 class="login-welcome-title">
                        Welcome to <span class="role-highlight">{{ $config['name'] }} Portal</span>
                    </h1>
                    <div class="portal-tri-line left-align"></div>

                    <p class="login-welcome-desc">
                        Please enter your verified school credentials to continue. Access is monitored and protected under Christ Centered Academy institutional policies.
                    </p>
                </div>

                {{-- Right Login Form Card --}}
                <div class="login-form-card">
                    <div class="form-header-box">
                        <div class="form-role-circle-badge icon-{{ $activePortal }}">
                            <i data-lucide="{{ $config['icon'] }}" style="width: 38px; height: 38px;"></i>
                        </div>
                        <h2>{{ $config['login_title'] }}</h2>
                        <p>{{ $config['subtitle'] }}</p>
                    </div>

                    {{-- Error Flash Alert --}}
                    @if(session('error') || $errors->any())
                        <div class="portal-alert-error">
                            <i data-lucide="alert-circle" style="width: 20px; height: 20px; flex-shrink: 0; margin-top: 1px;"></i>
                            <div>
                                <strong>Authentication Notice:</strong>
                                <div>{{ session('error') ?? $errors->first() }}</div>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <input type="hidden" name="portal" value="{{ $activePortal }}">

                        {{-- Input 1: Email / Username / Student ID --}}
                        <div class="form-field-group">
                            <label for="login_input" class="form-field-label">
                                <i data-lucide="{{ $activePortal === 'student' ? 'id-card' : 'user' }}" style="width: 15px; height: 15px; color: #143a91;"></i>
                                <span>{{ $activePortal === 'student' ? 'Student ID Number' : 'Email Address or Username' }}</span>
                            </label>
                            <div class="input-wrapper-relative">
                                <input 
                                    type="text" 
                                    id="login_input" 
                                    name="login" 
                                    value="{{ old('login') }}" 
                                    required 
                                    autofocus 
                                    placeholder="{{ $config['placeholder'] }}"
                                    class="modern-form-input"
                                >
                                <span class="input-icon-lead">
                                    <i data-lucide="{{ $activePortal === 'student' ? 'id-card' : 'mail' }}" style="width: 18px; height: 18px;"></i>
                                </span>
                            </div>
                        </div>

                        {{-- Input 2: Password --}}
                        <div class="form-field-group">
                            <label for="password_input" class="form-field-label">
                                <i data-lucide="lock" style="width: 15px; height: 15px; color: #143a91;"></i>
                                <span>Security Password</span>
                            </label>
                            <div class="input-wrapper-relative">
                                <input 
                                    type="password" 
                                    id="password_input" 
                                    name="password" 
                                    required 
                                    placeholder="Enter your confidential password"
                                    class="modern-form-input"
                                >
                                <span class="input-icon-lead">
                                    <i data-lucide="key-round" style="width: 18px; height: 18px;"></i>
                                </span>
                                <button type="button" id="toggle_password_btn" class="password-toggle-btn" title="Toggle password visibility">
                                    <i data-lucide="eye" id="toggle_eye_icon" style="width: 18px; height: 18px;"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Options: Remember & Forgot --}}
                        <div class="form-aux-row">
                            <label class="remember-control">
                                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <span>Remember my login</span>
                            </label>
                            <a href="{{ route('password.request', ['portal' => $activePortal]) }}" class="forgot-link">Forgot password?</a>
                        </div>

                        {{-- Consent Checkbox: Terms and Conditions & Privacy Policy --}}
                        <div class="terms-consent-row @error('terms') has-error @enderror">
                            <label class="terms-consent-control" for="terms_consent">
                                <input 
                                    type="checkbox" 
                                    name="terms" 
                                    id="terms_consent" 
                                    value="1" 
                                    required 
                                    {{ old('terms') ? 'checked' : '' }}
                                    style="accent-color: {{ $config['color'] ?? '#07095a' }};"
                                >
                                <span class="terms-consent-text">
                                    I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" style="color: {{ $config['color'] ?? '#07095a' }};">Terms and Conditions</a> and acknowledge the <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer" style="color: {{ $config['color'] ?? '#07095a' }};">Privacy Policy</a>.
                                </span>
                            </label>
                            @error('terms')
                                <div style="font-size: 0.78rem; color: #dc2626; margin-top: 6px; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i>
                                    <span>{{ $message }}</span>
                                </div>
                            @enderror
                        </div>

                        {{-- Cloudflare Turnstile Human Verification --}}
                        <x-turnstile />

                        {{-- Submit Button --}}
                        <button 
                            type="submit" 
                            class="btn-login-submit" 
                            style="background: {{ $config['btn_bg'] }}; color: {{ $config['btn_text'] }};"
                        >
                            <span>Sign In to {{ $config['name'] }} Portal</span>
                            <i data-lucide="arrow-right" style="width: 18px; height: 18px; color: {{ $config['btn_icon'] }};"></i>
                        </button>

                        @if(in_array($activePortal, ['parent', 'student']))
                            <div style="text-align: center; margin-top: 1.25rem; font-size: 0.85rem; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 10px 14px;">
                                <i data-lucide="shield-check" style="width: 14px; height: 14px; color: {{ $config['color'] }}; vertical-align: middle; margin-right: 4px;"></i>
                                Official {{ $config['name'] }} accounts are registered and issued exclusively by the <strong>CCA Registrar's Office</strong> upon enrollment.
                            </div>
                        @endif

                        {{-- Footer Support Help --}}
                        <div class="login-help-footer">
                            Need technical support or account credentials?
                            <br>
                            <a href="{{ route('contact') }}">Contact CCA School Registrar or IT Administrator</a>
                        </div>

                        {{-- Institutional Security Badge --}}
                        <div style="text-align: center; margin-top: 0.85rem; font-size: 0.74rem; color: #94a3b8; display: flex; align-items: center; justify-content: center; gap: 6px;">
                            <i data-lucide="shield-check" style="width: 13px; height: 13px; color: #10b981;"></i>
                            <span>Protected by CCA Multi-Portal Security &bull; R.A. 10173 Compliant</span>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        try {
            sessionStorage.removeItem('cca_tutorial_closed');
        } catch (e) {}

        // Lucide icon re-creation
        if (window.lucide) {
            lucide.createIcons();
        }

        // Password visibility toggle
        const toggleBtn = document.getElementById('toggle_password_btn');
        const passInput = document.getElementById('password_input');
        const eyeIcon = document.getElementById('toggle_eye_icon');

        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', () => {
                const isPass = passInput.getAttribute('type') === 'password';
                passInput.setAttribute('type', isPass ? 'text' : 'password');
                
                // Swap icon
                if (eyeIcon) {
                    eyeIcon.setAttribute('data-lucide', isPass ? 'eye-off' : 'eye');
                    if (window.lucide) lucide.createIcons();
                }
            });
        }

        // Mobile Portal Selection Carousel Scroll & Indicators
        const carousel = document.getElementById('portalSelectionCarousel');
        const dots = document.querySelectorAll('#carouselDots .carousel-dot');
        if (carousel && dots.length > 0) {
            const cards = carousel.querySelectorAll('.portal-selection-card');
            let isTicking = false;

            const updateActiveDot = () => {
                const carouselRect = carousel.getBoundingClientRect();
                const carouselCenter = carouselRect.left + carouselRect.width / 2;
                let closestIdx = 0;
                let minDiff = Infinity;

                cards.forEach((card, idx) => {
                    const cardRect = card.getBoundingClientRect();
                    const cardCenter = cardRect.left + cardRect.width / 2;
                    const diff = Math.abs(carouselCenter - cardCenter);
                    if (diff < minDiff) {
                        minDiff = diff;
                        closestIdx = idx;
                    }
                });

                dots.forEach((dot, idx) => {
                    dot.classList.toggle('active', idx === closestIdx);
                });
                isTicking = false;
            };

            carousel.addEventListener('scroll', () => {
                if (!isTicking) {
                    window.requestAnimationFrame(updateActiveDot);
                    isTicking = true;
                }
            }, { passive: true });

            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    const idx = parseInt(dot.getAttribute('data-index'), 10);
                    if (cards[idx]) {
                        cards[idx].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    }
                });
            });
        }
    });
</script>
@endsection
