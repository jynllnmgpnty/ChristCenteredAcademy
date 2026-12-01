@extends('layouts.app')

@section('title', 'Christ Centered Academy of Lipa City Inc. - Home')
@section('meta_description', 'Christ Centered Academy of Lipa City Inc. provides Christ-centered education for Kindergarten to Grade 6 in Lipa City, Batangas.')

@section('content')
<style>
    /* ==========================================================================
       CCA OFFICIAL SYNCHRONIZED BRAND SYSTEM:
       - BLUE:   #07095a (Deep Navy), #143a91 (Royal Blue), #1e3a8a, #e0e7ff, #eff6ff
       - RED:    #cf0707 (Crimson Red), #e0130d, #fee2e2
       - YELLOW: #ffde1b (Golden Yellow), #f59e0b, #b45309, #fef9c3
       - Crisp White: #ffffff
       ========================================================================== */

    body {
        background: #ffffff;
        color: #07095a;
        font-family: 'Outfit', 'Montserrat', sans-serif;
    }

    /* ==========================================================================
       HERO SECTION - SYNCHRONIZED WITH CCA PAGES
       ========================================================================== */
    .cca-home {
        overflow: hidden;
    }

    .home-hero {
        min-height: 660px;
        padding-top: 80px;
        position: relative;
        display: flex;
        align-items: center;
        background: #ffffff;
        isolation: isolate;
        overflow: hidden;
    }

    .hero-collage {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(90deg, #ffffff 0%, #ffffff 32%, rgba(255,255,255,0.85) 45%, rgba(20,58,145,0.45) 65%, rgba(7,9,90,0.88) 100%),
            linear-gradient(180deg, rgba(255,255,255,0) 45%, rgba(255,255,255,0.85) 100%),
            url('{{ asset($cms['home.hero_image'] ?? 'images/hero-bg.png') }}');
        background-size: cover;
        background-position: center right;
        z-index: 0;
        pointer-events: none;
    }

    /* Wave Overlays in Official Blue, Yellow, Red */
    .hero-wave {
        position: absolute;
        left: 32%;
        right: 0;
        bottom: 0;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        pointer-events: none;
    }

    .hero-wave-yellow {
        height: 180px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23ffde1b' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 2;
        opacity: 0.96;
    }

    .hero-wave-red {
        height: 150px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23cf0707' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 3;
        opacity: 0.96;
    }

    .hero-wave-blue {
        height: 120px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%2307095a' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 4;
    }

    .hero-content-home {
        position: relative;
        z-index: 5;
        max-width: 720px;
        padding: 80px 24px 130px;
    }

    /* ─── DepEd Recognized Badge with Red, Gold, Blue Rotating Glow ─── */
    .hero-badge-outer {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 22px;
        isolation: isolate;
        width: fit-content;
        max-width: 100%;
    }

    @property --glow-angle {
        syntax: '<angle>';
        initial-value: 0deg;
        inherits: false;
    }

    /* Outer wrapper for sharp rotating border stroke with red, gold, blue glow */
    .hero-badge-ring {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2.5px;
        border-radius: 9999px;
        background: conic-gradient(from var(--glow-angle, 0deg), #cf0707 0%, #ffde1b 33.3%, #143a91 66.6%, #cf0707 100%);
        animation: ccaSpinAngle 4s linear infinite, badgeGlowBreath 3.5s ease-in-out infinite alternate;
        box-shadow: 0 0 16px rgba(255, 222, 27, 0.4), 0 0 24px rgba(207, 7, 7, 0.22), 0 4px 14px rgba(7, 9, 90, 0.12);
        z-index: 1;
    }

    @keyframes ccaSpinAngle {
        0% { --glow-angle: 0deg; }
        100% { --glow-angle: 360deg; }
    }

    @keyframes badgeGlowBreath {
        0% {
            box-shadow: 0 0 14px rgba(255, 222, 27, 0.35), 0 0 20px rgba(207, 7, 7, 0.18), 0 4px 12px rgba(7, 9, 90, 0.1);
        }
        50% {
            box-shadow: 0 0 20px rgba(20, 58, 145, 0.45), 0 0 26px rgba(255, 222, 27, 0.4), 0 6px 16px rgba(7, 9, 90, 0.15);
        }
        100% {
            box-shadow: 0 0 18px rgba(207, 7, 7, 0.4), 0 0 24px rgba(255, 222, 27, 0.35), 0 4px 12px rgba(7, 9, 90, 0.1);
        }
    }

    /* Inner badge pill */
    .hero-tag-pill {
        position: relative;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        color: #07095a;
        padding: 6px 18px;
        border-radius: 9999px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.78rem;
        font-weight: 900;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
        white-space: nowrap;
    }

    .hero-tag-pill span.dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #cf0707;
        box-shadow: 0 0 8px #cf0707;
        flex-shrink: 0;
        animation: dotGlowPulse 2s ease-in-out infinite;
    }

    @keyframes dotGlowPulse {
        0%, 100% { transform: scale(1); box-shadow: 0 0 6px #cf0707; }
        50% { transform: scale(1.3); box-shadow: 0 0 12px #cf0707; }
    }

    /* ─── Hero Headings ─── */
    .home-hero-title {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(2.4rem, 4.6vw, 4.4rem);
        line-height: 1.1;
        letter-spacing: -0.025em;
        margin: 0 0 16px;
        font-weight: 900;
    }

    .home-hero-tagline {
        color: #143a91;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.1rem, 1.8vw, 1.35rem);
        line-height: 1.4;
        margin: 0 0 22px;
        font-weight: 700;
        max-width: 620px;
    }

    /* ─── Transparent Bible Verse Section ─── */
    .hero-verse-card {
        display: flex;
        align-items: stretch;
        gap: 14px;
        background: transparent !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        border: none !important;
        border-radius: 0;
        padding: 4px 0;
        margin: 0 0 28px;
        max-width: 640px;
        box-shadow: none !important;
        transition: transform 0.25s ease;
    }

    .hero-verse-card:hover {
        transform: translateY(-2px);
        box-shadow: none !important;
    }

    .hero-verse-bar {
        width: 4.5px;
        border-radius: 9999px;
        background: #ffde1b;
        flex-shrink: 0;
        box-shadow: 0 0 10px rgba(255, 222, 27, 0.5);
    }

    .hero-verse-body {
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 6px;
        min-width: 0;
    }

    .hero-verse-text {
        margin: 0;
        padding: 0;
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.95rem, 1.35vw, 1.08rem);
        font-weight: 700;
        line-height: 1.45;
        letter-spacing: -0.01em;
    }

    .hero-verse-cite {
        display: block;
        font-style: normal;
        color: #143a91;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.84rem, 1.1vw, 0.92rem);
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    /* ─── Hero Action Buttons ─── */
    .hero-actions-home {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: center;
    }

    .home-btn {
        min-height: 52px;
        padding: 0 28px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-family: 'Outfit', sans-serif;
        font-size: 1.02rem;
        font-weight: 800;
        text-decoration: none;
        letter-spacing: 0.01em;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }

    .home-btn .btn-icon-start {
        width: 22px;
        height: 22px;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }

    .home-btn .btn-arrow {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }

    .home-btn:hover .btn-arrow {
        transform: translateX(4px);
    }

    .home-btn:hover .btn-icon-start {
        transform: scale(1.1);
    }

    .home-btn-primary {
        background: #07095a;
        color: #ffffff;
        border: 2px solid #ffde1b;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.25);
    }

    .home-btn-primary:hover {
        background: #cf0707;
        border-color: #ffde1b;
        color: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(207, 7, 7, 0.35);
    }

    .home-btn-outline {
        background: #ffffff;
        color: #cf0707;
        border: 2.2px solid #cf0707;
        box-shadow: 0 4px 14px rgba(207, 7, 7, 0.1);
    }

    .home-btn-outline:hover {
        background: #cf0707;
        color: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(207, 7, 7, 0.25);
    }

    .home-btn i {
        width: 20px;
        height: 20px;
        transition: transform 0.2s ease;
    }

    .home-btn:hover i {
        transform: scale(1.15);
    }

    /* ==========================================================================
       STUDENT HUB & ACADEMIC PROGRAMS SECTION
       ========================================================================== */
    .services-programs {
        padding: 80px 24px 90px;
        background: #ffffff;
        position: relative;
    }

    .services-programs-inner {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 380px 1fr;
        gap: 64px;
        align-items: start;
    }

    .home-section-title-wrap {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }

    .section-icon-badge {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #07095a;
        color: #ffde1b;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    .home-section-title {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.6rem, 2.2vw, 2.1rem);
        font-weight: 900;
        letter-spacing: -0.01em;
        margin: 0;
        text-transform: uppercase;
    }

    /* Student Hub Cards */
    .hub-list {
        display: grid;
        gap: 16px;
    }

    .hub-card-modern {
        background: #ffffff;
        border: 2px solid rgba(7, 9, 90, 0.12);
        border-radius: 18px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        text-decoration: none;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.05);
        transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        width: 100%;
        text-align: left;
    }

    .hub-card-modern::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        width: 5px;
        background: var(--hub-accent, #07095a);
        transition: width 0.25s ease;
    }

    .hub-card-modern:hover {
        transform: translateY(-4px);
        border-color: var(--hub-accent, #07095a);
        box-shadow: 0 12px 28px rgba(7, 9, 90, 0.14);
    }

    .hub-card-modern:hover::before {
        width: 8px;
    }

    .hub-card-icon-tile {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--hub-tile-bg, #07095a);
        color: var(--hub-tile-color, #ffffff);
        box-shadow: 0 6px 16px var(--hub-shadow, rgba(7, 9, 90, 0.2));
        flex-shrink: 0;
        transition: transform 0.25s ease;
    }

    .hub-card-modern:hover .hub-card-icon-tile {
        transform: scale(1.1) rotate(4deg);
    }

    .hub-card-content {
        flex: 1;
        min-width: 0;
    }

    .hub-card-tag {
        font-size: 0.65rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--hub-accent, #07095a);
        background: var(--hub-tag-bg, rgba(7, 9, 90, 0.08));
        padding: 3px 8px;
        border-radius: 10px;
        display: inline-block;
        margin-bottom: 4px;
        border: 1px solid var(--hub-accent, #07095a);
    }

    .hub-card-title {
        font-size: 1.1rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        margin: 0 0 2px;
    }

    .hub-card-desc {
        font-size: 0.82rem;
        color: #143a91;
        font-weight: 600;
        margin: 0;
        line-height: 1.35;
    }

    .hub-card-arrow {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(7, 9, 90, 0.05);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #07095a;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .hub-card-modern:hover .hub-card-arrow {
        background: var(--hub-accent, #07095a);
        color: #ffffff;
        transform: translateX(4px);
    }

    /* ==========================================================================
       ACADEMIC PROGRAMS DISPLAY (PURE PRESENTATION DESIGN - NOT BUTTONS)
       ========================================================================== */
    .program-grid-modern {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    /* Program Presentation Card: Informational only, cursor default, no button click */
    .program-card-modern {
        background: #ffffff;
        border: 2px solid rgba(7, 9, 90, 0.12);
        border-radius: 18px;
        padding: 20px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
        cursor: default;
        user-select: none;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .program-card-modern::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--prog-color, #07095a);
    }

    .program-card-modern:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.08);
    }

    .prog-card-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .prog-badge-num {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: var(--prog-bg, #eff6ff);
        color: var(--prog-color, #07095a);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        box-shadow: 0 4px 10px rgba(7, 9, 90, 0.1);
        border: 1.5px solid var(--prog-color, #07095a);
    }

    .prog-title {
        font-size: 1.15rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        margin: 0 0 2px;
    }

    .prog-subtitle {
        font-size: 0.76rem;
        font-weight: 800;
        color: var(--prog-color, #07095a);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .prog-status-pill {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 4px 10px;
        border-radius: 20px;
        background: var(--prog-bg, #eff6ff);
        color: var(--prog-color, #07095a);
        border: 1px solid var(--prog-color, #07095a);
    }

    .program-card-centered {
        grid-column: 1 / -1;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        border: 2px solid #ffde1b;
        color: #ffffff;
    }

    .program-card-centered .prog-title {
        color: #ffffff;
    }

    .program-card-centered .prog-subtitle {
        color: #ffde1b;
    }

    .program-card-centered .prog-badge-num {
        background: #ffde1b;
        color: #07095a;
        border-color: #ffde1b;
    }

    .program-card-centered .prog-status-pill {
        background: rgba(255, 222, 27, 0.2);
        color: #ffde1b;
        border-color: #ffde1b;
    }

    /* Program Color Variants (Strictly Blue, Yellow, Red) */
    .prog-blue {
        --prog-color: #07095a;
        --prog-bg: #e0e7ff;
    }

    .prog-red {
        --prog-color: #cf0707;
        --prog-bg: #fee2e2;
    }

    .prog-yellow {
        --prog-color: #b45309;
        --prog-bg: #fef9c3;
    }

    /* ==========================================================================
       FAITH BAND - DEEP NAVY, GOLD, RED
       ========================================================================== */
    .faith-band-modern {
        background: linear-gradient(135deg, #07095a 0%, #0d226b 40%, #143a91 100%);
        color: #ffffff;
        min-height: 128px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 32px;
        padding: 24px 20px;
        position: relative;
        border-top: 4px solid #ffde1b;
        border-bottom: 4px solid #cf0707;
        box-shadow: inset 0 6px 16px rgba(0, 0, 0, 0.35);
    }

    .faith-band-title {
        font-family: Georgia, 'Times New Roman', serif;
        font-size: clamp(2.2rem, 4.2vw, 3.8rem);
        font-weight: 700;
        font-style: italic;
        color: #ffde1b;
        text-shadow: 0 3px 12px rgba(0, 0, 0, 0.4);
        letter-spacing: 0.03em;
        text-align: center;
        margin: 0;
    }

    .faith-divider-line {
        height: 2px;
        background: linear-gradient(90deg, transparent, #ffde1b, transparent);
        flex: 1;
        max-width: 480px;
    }

    /* ==========================================================================
       ANNOUNCEMENTS & UPDATES SECTION - CCA BRANDED (RESPONSIVE & TOUCH-READY)
       ========================================================================== */
    .home-announcements {
        padding: 80px 24px 92px;
        background: #ffffff;
        position: relative;
        overflow: hidden;
    }

    .announcements-container {
        max-width: 1340px;
        margin: 0 auto;
        padding: 0 20px;
        position: relative;
    }

    .announcements-header {
        margin-bottom: 38px;
        text-align: center;
    }

    .announcements-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fee2e2;
        color: #cf0707;
        padding: 5px 16px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 900;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 12px;
        border: 1.5px solid #cf0707;
    }

    .announcements-title {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.8rem, 3.2vw, 2.6rem);
        font-weight: 900;
        margin: 0 0 10px;
        text-transform: uppercase;
        letter-spacing: -0.01em;
    }

    .announcements-subtitle {
        color: #143a91;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.9rem, 1.4vw, 1.05rem);
        font-weight: 600;
        margin: 0 auto;
        max-width: 640px;
    }

    /* ==========================================================================
       ANNOUNCEMENT CAROUSEL STYLES (SPOTLIGHT FOCUS & DEPTH BLUR)
       ========================================================================== */
    .announcement-carousel-wrapper {
        position: relative;
        width: 100%;
        margin: 0 auto;
    }

    .announcement-carousel-viewport {
        overflow: hidden;
        border-radius: 24px;
        padding: 18px 0 24px 0;
        user-select: none;
        -webkit-user-select: none;
        width: 100%;
        position: relative;
        touch-action: pan-y;
    }

    .announcement-carousel-track {
        display: flex;
        gap: 28px;
        position: relative;
        will-change: transform;
        transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        align-items: stretch;
    }

    .announcement-carousel-track.no-transition {
        transition: none !important;
    }

    /* Floating side navigation buttons (Tablets & Desktops) */
    .carousel-side-nav {
        position: absolute;
        top: calc(50% - 30px);
        transform: translateY(-50%);
        width: 44px !important;
        height: 44px !important;
        min-height: 44px !important;
        max-height: 44px !important;
        min-width: 44px !important;
        max-width: 44px !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        border: 2px solid #07095a !important;
        color: #07095a !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        z-index: 15;
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.16) !important;
        transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1) !important;
        padding: 0 !important;
    }

    .carousel-side-nav.prev {
        left: -18px;
    }

    .carousel-side-nav.next {
        right: -18px;
    }

    .carousel-side-nav:hover {
        background: #07095a !important;
        color: #ffde1b !important;
        border-color: #07095a !important;
        transform: translateY(-50%) scale(1.08) !important;
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.28) !important;
    }

    @media (max-width: 900px) {
        .carousel-side-nav {
            display: none !important;
        }
    }

    /* Carousel Slides: Default / distant slides */
    .announcement-carousel-slide {
        flex: 0 0 520px;
        max-width: 82vw;
        min-width: 0;
        box-sizing: border-box;
        transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1), 
                    filter 0.55s cubic-bezier(0.22, 1, 0.36, 1), 
                    opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        transform: scale(0.92);
        filter: blur(4px) saturate(0.85);
        opacity: 0.65;
        user-select: none;
        cursor: pointer;
        position: relative;
        z-index: 1;
        -webkit-font-smoothing: antialiased;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }

    /* Flanking Left & Right cards */
    .announcement-carousel-slide.is-left,
    .announcement-carousel-slide.is-right {
        filter: blur(3px) saturate(0.9);
        opacity: 0.78;
        transform: scale(0.95);
        z-index: 4;
    }

    .announcement-carousel-slide:hover:not(.is-focused) {
        opacity: 0.92;
        filter: blur(1.5px) saturate(0.96);
    }

    /* Focused Center Card: Crisp, vibrant, elevated */
    .announcement-carousel-slide.is-focused {
        transform: scale(1.02);
        filter: none !important;
        opacity: 1;
        z-index: 10;
        cursor: default;
    }

    .announcement-carousel-slide.is-focused .announcement-card-modern {
        border-color: #07095a;
        box-shadow: 0 20px 42px -8px rgba(7, 9, 90, 0.22), 0 4px 12px rgba(7, 9, 90, 0.08);
        transform: translateY(-2px);
    }

    .announcement-carousel-slide.is-focused .date-chip-modern {
        transform: scale(1.04);
    }

    /* Card styling */
    .announcement-card-modern {
        background: #ffffff;
        border: 2px solid rgba(7, 9, 90, 0.12);
        border-radius: 20px;
        padding: 22px 24px;
        display: flex;
        gap: 18px;
        align-items: flex-start;
        text-decoration: none;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        height: 100%;
        box-sizing: border-box;
        min-height: 165px;
    }

    .announcement-card-modern::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--date-accent, #07095a);
    }

    .announcement-card-modern:hover {
        transform: translateY(-3px);
        border-color: var(--date-accent, #07095a);
        box-shadow: 0 14px 28px rgba(7, 9, 90, 0.12);
    }

    .date-chip-modern {
        width: 66px;
        height: 70px;
        border-radius: 14px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: var(--date-bg, #07095a);
        color: var(--date-color, #ffffff);
        box-shadow: 0 6px 14px var(--date-shadow, rgba(7, 9, 90, 0.2));
        flex-shrink: 0;
        line-height: 1.1;
        border: 2px solid var(--date-accent, #07095a);
        transition: transform 0.25s ease;
    }

    .announcement-card-modern:hover .date-chip-modern {
        transform: scale(1.06);
    }

    .date-chip-modern small {
        font-size: 0.68rem;
        font-weight: 900;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .date-chip-modern strong {
        font-size: 1.6rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
    }

    .chip-yellow {
        --date-accent: #b45309;
        --date-bg: #ffde1b;
        --date-color: #07095a;
        --date-shadow: rgba(255, 222, 27, 0.4);
    }

    .chip-red {
        --date-accent: #cf0707;
        --date-bg: #cf0707;
        --date-color: #ffffff;
        --date-shadow: rgba(207, 7, 7, 0.3);
    }

    .chip-blue {
        --date-accent: #07095a;
        --date-bg: #07095a;
        --date-color: #ffde1b;
        --date-shadow: rgba(7, 9, 90, 0.3);
    }

    .announcement-info {
        flex: 1;
        min-width: 0;
    }

    .announcement-audience-tag {
        font-size: 0.68rem;
        font-weight: 900;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #07095a;
        background: rgba(7, 9, 90, 0.08);
        padding: 3px 9px;
        border-radius: 8px;
        border: 1px solid rgba(7, 9, 90, 0.2);
        display: inline-block;
        margin-bottom: 6px;
    }

    .announcement-title-modern {
        font-size: 1.12rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        margin: 0 0 6px;
        line-height: 1.32;
        transition: color 0.2s ease;
    }

    .announcement-card-modern:hover .announcement-title-modern {
        color: #cf0707;
    }

    .announcement-desc-modern {
        font-size: 0.88rem;
        color: #143a91;
        font-weight: 500;
        line-height: 1.48;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Bottom Controls */
    .carousel-controls-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-top: 20px;
        padding: 0 4px;
    }

    .carousel-nav-group {
        display: inline-flex;
        align-items: center;
        gap: 12px;
    }

    .carousel-btn-nav {
        width: 32px !important;
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        border: 1.5px solid rgba(7, 9, 90, 0.25) !important;
        color: #07095a !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.08) !important;
        flex-shrink: 0 !important;
    }

    .carousel-btn-nav:hover,
    .carousel-btn-nav:focus-visible {
        background: #07095a !important;
        color: #ffde1b !important;
        border-color: #07095a !important;
        transform: scale(1.08);
        box-shadow: 0 4px 10px rgba(7, 9, 90, 0.2) !important;
    }

    .carousel-indicators {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .carousel-dot {
        width: 8px !important;
        height: 8px !important;
        min-height: 8px !important;
        max-height: 8px !important;
        min-width: 8px !important;
        max-width: 8px !important;
        border-radius: 9999px !important;
        background: #cbd5e1 !important;
        border: none !important;
        cursor: pointer !important;
        transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1) !important;
        padding: 0 !important;
        margin: 0 !important;
        flex-shrink: 0 !important;
        position: relative !important;
        box-sizing: content-box !important;
    }

    .carousel-dot::after {
        content: '';
        position: absolute;
        top: -12px;
        bottom: -12px;
        left: -6px;
        right: -6px;
    }

    .carousel-dot.active {
        width: 26px !important;
        max-width: 26px !important;
        background: #07095a !important;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.3) !important;
    }

    .carousel-autoplay-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 800;
        color: #07095a;
        user-select: none;
    }

    .autoplay-pulse {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulseGreen 2s infinite;
        flex-shrink: 0;
    }

    @keyframes pulseGreen {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .announcements-action-wrapper {
        display: flex;
        justify-content: center;
        margin-top: 40px;
    }

    .btn-view-all-announcements {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff !important;
        font-weight: 900;
        font-size: 0.96rem;
        padding: 13px 34px;
        border-radius: 30px;
        border: 2px solid #ffde1b;
        text-decoration: none;
        letter-spacing: 0.02em;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.22);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-view-all-announcements:hover {
        background: #cf0707;
        color: #ffde1b !important;
        border-color: #ffde1b;
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(207, 7, 7, 0.35);
    }

    /* --------------------------------------------------------------------------
       RESPONSIVE BREAKPOINTS (Tablets, Split-screen, Phones, Foldables)
       -------------------------------------------------------------------------- */
    @media (max-width: 1024px) {
        .announcement-carousel-slide {
            flex: 0 0 460px;
            max-width: 78vw;
        }
    }

    @media (max-width: 768px) {
        .home-announcements {
            padding: 48px 12px 60px;
        }

        .announcements-container {
            padding: 0 4px;
        }

        .announcements-header {
            margin-bottom: 26px;
        }

        .announcements-title {
            font-size: 1.85rem;
            margin-bottom: 6px;
        }

        .announcements-subtitle {
            font-size: 0.92rem;
        }

        .announcement-carousel-viewport {
            border-radius: 18px;
            padding: 10px 0 16px 0;
        }

        .announcement-carousel-track {
            gap: 16px;
        }

        /* DISABLE BLUR ON MOBILE FOR 100% CRISP RENDERING */
        .announcement-carousel-slide,
        .announcement-carousel-slide.is-left,
        .announcement-carousel-slide.is-right,
        .announcement-carousel-slide.is-focused {
            filter: none !important;
        }

        .announcement-carousel-slide {
            flex: 0 0 calc(100% - 44px);
            max-width: calc(100% - 44px);
            transform: scale(0.96);
            opacity: 0.6;
        }

        .announcement-carousel-slide.is-focused {
            transform: scale(1);
            opacity: 1;
        }

        .announcement-card-modern {
            padding: 16px 16px;
            gap: 14px;
            border-radius: 16px;
            min-height: auto;
        }

        .date-chip-modern {
            width: 56px;
            height: 60px;
            min-width: 56px;
            border-radius: 12px;
        }

        .date-chip-modern small {
            font-size: 0.64rem;
        }

        .date-chip-modern strong {
            font-size: 1.4rem;
        }

        .announcement-audience-tag {
            font-size: 0.64rem;
            padding: 2px 7px;
            margin-bottom: 4px;
        }

        .announcement-title-modern {
            font-size: 1.02rem;
            line-height: 1.32;
            margin-bottom: 4px;
        }

        .announcement-desc-modern {
            font-size: 0.82rem;
            line-height: 1.42;
            -webkit-line-clamp: 2;
        }

        .carousel-controls-bottom {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 16px;
        }

        .announcements-action-wrapper {
            margin-top: 32px;
        }

        .btn-view-all-announcements {
            padding: 12px 28px;
            font-size: 0.9rem;
        }
    }

    @media (max-width: 480px) {
        .home-announcements {
            padding: 38px 8px 52px;
        }

        .announcements-container {
            padding: 0;
        }

        .announcements-title {
            font-size: 1.6rem;
        }

        .announcement-carousel-viewport {
            border-radius: 16px;
            padding: 8px 0 14px 0;
        }

        .announcement-carousel-track {
            gap: 12px;
        }

        .announcement-carousel-slide {
            flex: 0 0 calc(100% - 32px);
            max-width: calc(100% - 32px);
        }

        .announcement-card-modern {
            padding: 14px 14px;
            gap: 12px;
            border-radius: 14px;
        }

        .date-chip-modern {
            width: 50px;
            height: 56px;
            min-width: 50px;
            border-radius: 10px;
        }

        .date-chip-modern strong {
            font-size: 1.28rem;
        }

        .date-chip-modern small {
            font-size: 0.6rem;
        }

        .announcement-title-modern {
            font-size: 0.98rem;
        }

        .announcement-desc-modern {
            font-size: 0.78rem;
        }
    }

    @media (max-width: 359px) {
        .announcement-carousel-slide {
            flex: 0 0 calc(100% - 20px);
            max-width: calc(100% - 20px);
        }

        .announcement-carousel-track {
            gap: 8px;
        }

        .announcement-card-modern {
            padding: 12px 10px;
            gap: 10px;
        }

        .date-chip-modern {
            width: 44px;
            height: 50px;
            min-width: 44px;
            border-radius: 8px;
        }

        .date-chip-modern strong {
            font-size: 1.15rem;
        }

        .date-chip-modern small {
            font-size: 0.58rem;
        }

        .announcement-title-modern {
            font-size: 0.9rem;
        }
    }

    /* ==========================================================================
       PARENT FEEDBACK & STAR RATINGS SECTION - CCA BRANDED (RESPONSIVE & TOUCH-READY)
       ========================================================================== */
    .home-parent-reviews {
        padding: 80px 24px 92px;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        border-top: 1.5px solid #e2e8f0;
        position: relative;
        overflow: hidden;
    }

    .parent-reviews-container {
        max-width: 1280px;
        margin: 0 auto;
        position: relative;
    }

    .parent-reviews-header {
        margin-bottom: 34px;
        text-align: center;
    }

    .parent-reviews-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fef3c7;
        color: #b45309;
        padding: 6px 18px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 900;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 12px;
        border: 1.5px solid #f59e0b;
    }

    .parent-reviews-title {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.8rem, 3.2vw, 2.6rem);
        font-weight: 900;
        margin: 0 0 10px;
        text-transform: uppercase;
        letter-spacing: -0.01em;
    }

    .parent-reviews-subtitle {
        color: #143a91;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(0.9rem, 1.4vw, 1.05rem);
        font-weight: 600;
        margin: 0 auto;
        max-width: 680px;
    }

    /* Trust Metric Banner */
    .parent-reviews-metric-bar {
        background: #ffffff;
        border: 2px solid rgba(7, 9, 90, 0.1);
        border-radius: 20px;
        padding: 20px 32px;
        margin-bottom: 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        box-shadow: 0 8px 30px rgba(7, 9, 90, 0.06);
    }

    .metric-rating-cluster {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .metric-score-huge {
        font-size: 2.8rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        line-height: 1;
    }

    .metric-stars-box {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .metric-stars-row {
        display: flex;
        align-items: center;
        gap: 4px;
        color: #f59e0b;
    }

    .metric-sub-label {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 700;
    }

    .metric-trust-pills {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .trust-pill-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        padding: 8px 16px;
        font-size: 0.82rem;
        font-weight: 800;
        color: #07095a;
    }

    /* Filter Controls */
    .reviews-filter-bar {
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }

    .btn-review-filter {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 9999px;
        padding: 7px 18px;
        font-size: 0.82rem;
        font-weight: 800;
        color: #07095a;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.04);
        min-height: 38px !important;
    }

    .btn-review-filter:hover {
        border-color: #07095a;
        background: #f8fafc;
        transform: translateY(-1px);
    }

    .btn-review-filter.active {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.18);
    }

    /* Interactive Reviews Carousel / Ticker Wrapper */
    .reviews-carousel-wrapper {
        position: relative;
        width: 100%;
        margin: 0 auto;
    }

    /* Floating Side Navigation (Tablet & Desktop) */
    .review-side-nav {
        position: absolute;
        top: calc(50% - 24px);
        transform: translateY(-50%);
        width: 44px !important;
        height: 44px !important;
        min-height: 44px !important;
        max-height: 44px !important;
        min-width: 44px !important;
        max-width: 44px !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        border: 2px solid #07095a !important;
        color: #07095a !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        z-index: 15;
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.16) !important;
        transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1) !important;
        padding: 0 !important;
    }

    .review-side-nav.prev {
        left: -18px;
    }

    .review-side-nav.next {
        right: -18px;
    }

    .review-side-nav:hover {
        background: #07095a !important;
        color: #ffde1b !important;
        border-color: #07095a !important;
        transform: translateY(-50%) scale(1.08) !important;
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.28) !important;
    }

    @media (max-width: 900px) {
        .review-side-nav {
            display: none !important;
        }
    }

    /* Automated Continuous Scrolling Ticker (Hardware Accelerated & Responsive) */
    .reviews-scroll-outer {
        position: relative;
        width: 100%;
        overflow: hidden;
        padding: 10px 0 20px;
        mask-image: linear-gradient(to right, transparent, black 2.5%, black 97.5%, transparent);
        -webkit-mask-image: linear-gradient(to right, transparent, black 2.5%, black 97.5%, transparent);
        user-select: none;
        -webkit-user-select: none;
    }

    .reviews-scroll-track {
        display: flex;
        gap: 22px;
        --review-gap-half: 11px;
        width: max-content;
        align-items: stretch;
        padding: 4px 6px;
    }

    .reviews-scroll-track.is-auto-scroll {
        animation: autoScrollReviews 38s linear infinite;
        will-change: transform;
    }

    .reviews-scroll-outer:hover .reviews-scroll-track.is-auto-scroll,
    .reviews-scroll-track.is-auto-scroll.is-paused {
        animation-play-state: paused !important;
    }

    /* Centered Static Mode (when <= 3 reviews) */
    .reviews-scroll-outer.is-centered {
        mask-image: none !important;
        -webkit-mask-image: none !important;
        overflow: visible !important;
        display: flex !important;
        justify-content: center !important;
        padding: 10px 0 10px !important;
    }

    .reviews-scroll-track.is-centered {
        animation: none !important;
        transform: none !important;
        width: 100% !important;
        max-width: 1180px !important;
        justify-content: center !important;
        align-items: stretch !important;
        flex-wrap: nowrap !important;
        margin: 0 auto !important;
    }

    .reviews-scroll-track.is-centered .feedback-card-modern {
        cursor: default;
    }

    /* Prevent hovering / lifting effect when less than 3 */
    .reviews-scroll-track.is-centered .feedback-card-modern:hover {
        transform: none !important;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.05) !important;
        border-color: #e2e8f0 !important;
    }

    .reviews-scroll-track.is-centered.is-single .feedback-card-modern {
        width: 480px;
        max-width: 100%;
    }

    @keyframes autoScrollReviews {
        0% {
            transform: translateX(0);
        }
        100% {
            transform: translateX(calc(-50% - var(--review-gap-half, 11px)));
        }
    }

    /* Feedback Cards */
    .feedback-card-modern {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 20px;
        padding: 22px 24px;
        width: 360px;
        max-width: 85vw;
        flex-shrink: 0;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        box-sizing: border-box;
        cursor: pointer;
    }

    .feedback-card-modern:hover {
        transform: translateY(-4px);
        border-color: #07095a;
        box-shadow: 0 14px 32px rgba(7, 9, 90, 0.12);
    }

    .feedback-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .card-stars-row {
        display: flex;
        align-items: center;
        gap: 3px;
        color: #f59e0b;
    }

    .card-category-pill {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #07095a;
        background: rgba(7, 9, 90, 0.06);
        border: 1px solid rgba(7, 9, 90, 0.12);
        padding: 3px 9px;
        border-radius: 6px;
    }

    .card-category-pill.pill-concern {
        background: #fff1f2;
        color: #be123c;
        border-color: #fecdd3;
    }

    .card-category-pill.pill-suggestion {
        background: #f8fafc;
        color: #475569;
        border-color: #cbd5e1;
    }

    .card-admin-action {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        padding: 7px 10px;
        margin: 6px 0 10px;
        font-size: 0.74rem;
        color: #14532d;
        line-height: 1.4;
    }

    .admin-action-head {
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 2px;
        color: #15803d;
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .admin-action-body {
        margin: 0;
        font-style: italic;
    }

    .card-resolution-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.65rem;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .card-resolution-pill.resolved {
        background: #e6f9ed;
        color: #1e7e34;
        border: 1px solid #bbf7d0;
    }

    .card-resolution-pill.reviewing {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .feedback-card-subject {
        font-size: 1.05rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
        color: #07095a;
        margin: 0 0 6px;
        line-height: 1.35;
    }

    .feedback-card-message {
        font-size: 0.86rem;
        color: #475569;
        line-height: 1.5;
        margin: 0 0 14px;
        flex-grow: 1;
        font-style: italic;
        display: -webkit-box;
        -webkit-line-clamp: 4;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .feedback-parent-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1.5px solid #f1f5f9;
        padding-top: 12px;
    }

    .parent-meta-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .parent-avatar-bubble {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffde1b;
        font-weight: 900;
        font-size: 0.92rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.15);
    }

    .parent-name-masked {
        font-size: 0.84rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: 0.03em;
        display: block;
    }

    .parent-verified-tag {
        font-size: 0.68rem;
        font-weight: 700;
        color: #166534;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
    }

    .parent-review-date {
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: 600;
    }

    /* Bottom Navigation Controls for Parent Feedback */
    .reviews-controls-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 18px;
        padding: 0 4px;
    }

    .reviews-nav-group {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .review-btn-nav {
        width: 32px !important;
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        border: 1.5px solid rgba(7, 9, 90, 0.25) !important;
        color: #07095a !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.08) !important;
        flex-shrink: 0 !important;
    }

    .review-btn-nav:hover,
    .review-btn-nav:focus-visible {
        background: #07095a !important;
        color: #ffde1b !important;
        border-color: #07095a !important;
        transform: scale(1.08);
        box-shadow: 0 4px 10px rgba(7, 9, 90, 0.2) !important;
    }

    .review-autoplay-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 800;
        color: #07095a;
        user-select: none;
    }

    /* Direct CTA to Parent Portal */
    .parent-portal-cta-box {
        text-align: center;
        margin-top: 36px;
        padding: 24px;
        background: #ffffff;
        border: 2px dashed rgba(7, 9, 90, 0.15);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .portal-cta-text h4 {
        margin: 0 0 4px;
        color: #07095a;
        font-size: 1.05rem;
        font-weight: 900;
        font-family: 'Outfit', sans-serif;
    }

    .portal-cta-text p {
        margin: 0;
        font-size: 0.85rem;
        color: #64748b;
    }

    .btn-submit-parent-review {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #07095a;
        color: #ffde1b !important;
        font-weight: 800;
        font-size: 0.85rem;
        padding: 10px 22px;
        border-radius: 9999px;
        border: 1.5px solid #ffde1b;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .btn-submit-parent-review:hover {
        background: #cf0707;
        color: #ffffff !important;
        border-color: #cf0707;
        transform: translateY(-2px);
    }

    /* ─── Empty State: No Parent Feedback Yet ─── */
    .parent-feedback-empty-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 24px;
        padding: 48px 36px;
        text-align: center;
        max-width: 860px;
        margin: 0 auto;
        box-shadow: 0 16px 40px rgba(7, 9, 90, 0.05);
        position: relative;
        overflow: hidden;
    }

    .parent-feedback-empty-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, #cf0707 0%, #ffde1b 50%, #143a91 100%);
    }

    .empty-glow-orbit {
        position: relative;
        width: 80px;
        height: 80px;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .empty-icon-shield {
        width: 72px;
        height: 72px;
        border-radius: 20px;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffde1b;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 26px rgba(7, 9, 90, 0.22);
        position: relative;
        z-index: 2;
    }

    #parent-feedback {
        scroll-margin-top: 80px;
    }

    .empty-main-icon {
        width: 36px;
        height: 36px;
        color: #ffde1b;
    }

    .empty-star-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        margin-bottom: 14px;
    }

    .empty-star-row i,
    .empty-star-row svg {
        width: 20px !important;
        height: 20px !important;
        color: #f59e0b !important;
        fill: #ffde1b !important;
        display: inline-block;
    }

    .empty-state-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        color: #143a91;
        padding: 5px 16px;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 12px;
    }

    .empty-badge-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #f59e0b;
        box-shadow: 0 0 8px #f59e0b;
    }

    .empty-state-headline {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.4rem, 2.2vw, 1.85rem);
        font-weight: 900;
        margin: 0 0 10px;
        letter-spacing: -0.01em;
    }

    .empty-state-description {
        color: #64748b;
        font-size: clamp(0.9rem, 1.3vw, 1rem);
        line-height: 1.6;
        max-width: 620px;
        margin: 0 auto 28px;
    }

    .empty-trust-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        max-width: 780px;
        margin: 0 auto 28px;
        text-align: left;
    }

    .empty-trust-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 14px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .empty-trust-item:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1;
        box-shadow: 0 6px 16px rgba(7, 9, 90, 0.05);
    }

    .empty-trust-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .empty-trust-content {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }

    .empty-trust-title {
        font-size: 0.82rem;
        font-weight: 800;
        color: #07095a;
        font-family: 'Outfit', sans-serif;
    }

    .empty-trust-desc {
        font-size: 0.74rem;
        color: #64748b;
        line-height: 1.4;
    }

    .empty-action-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }

    .btn-empty-feedback-cta {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: #07095a;
        color: #ffde1b !important;
        font-weight: 800;
        font-size: 0.95rem;
        padding: 13px 28px;
        border-radius: 9999px;
        border: 2px solid #ffde1b;
        text-decoration: none;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.2);
        transition: all 0.25s ease;
    }

    .btn-empty-feedback-cta:hover {
        background: #cf0707;
        color: #ffffff !important;
        border-color: #cf0707;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(207, 7, 7, 0.3);
    }

    .empty-portal-hint {
        font-size: 0.8rem;
        color: #94a3b8;
        margin: 0;
    }

    /* --------------------------------------------------------------------------
       RESPONSIVE BREAKPOINTS (Tablets, Split-screen, Phones, Foldables)
       -------------------------------------------------------------------------- */
    @media (max-width: 1024px) {
        .feedback-card-modern {
            width: 330px;
        }
    }

    @media (max-width: 768px) {
        .home-parent-reviews {
            padding: 48px 12px 60px;
        }

        .parent-reviews-header {
            margin-bottom: 24px;
        }

        .parent-reviews-title {
            font-size: 1.85rem;
            margin-bottom: 6px;
        }

        .parent-reviews-subtitle {
            font-size: 0.92rem;
        }

        .parent-reviews-metric-bar {
            padding: 18px 16px;
            border-radius: 16px;
            gap: 16px;
            justify-content: center;
            text-align: center;
        }

        .metric-rating-cluster {
            justify-content: center;
        }

        .metric-score-huge {
            font-size: 2.3rem;
        }

        .metric-trust-pills {
            justify-content: center;
            gap: 8px;
        }

        .trust-pill-item {
            font-size: 0.76rem;
            padding: 6px 12px;
        }

        .reviews-scroll-outer {
            mask-image: none !important;
            -webkit-mask-image: none !important;
            padding: 8px 0 16px;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            scroll-snap-type: x mandatory;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }

        .reviews-scroll-outer::-webkit-scrollbar {
            display: none;
        }

        .reviews-scroll-track {
            gap: 14px;
            --review-gap-half: 7px;
            flex-wrap: nowrap !important;
        }

        .reviews-scroll-track.is-centered {
            justify-content: flex-start !important;
            width: max-content !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 4px 12px !important;
        }

        .feedback-card-modern {
            width: calc(100vw - 44px);
            max-width: 320px;
            padding: 18px 16px;
            border-radius: 16px;
            scroll-snap-align: center;
            flex-shrink: 0 !important;
        }

        .feedback-card-subject {
            font-size: 1rem;
        }

        .feedback-card-message {
            font-size: 0.82rem;
            -webkit-line-clamp: 3;
        }

        .reviews-controls-bottom {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 14px;
        }

        .parent-portal-cta-box {
            flex-direction: column;
            text-align: center;
            gap: 14px;
            padding: 20px 16px;
            margin-top: 28px;
        }

        .parent-feedback-empty-card {
            padding: 32px 18px;
            border-radius: 20px;
        }

        .empty-trust-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .btn-empty-feedback-cta {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .home-parent-reviews {
            padding: 38px 8px 52px;
        }

        .parent-reviews-title {
            font-size: 1.6rem;
        }

        .parent-reviews-metric-bar {
            padding: 14px 12px;
            border-radius: 14px;
            gap: 12px;
        }

        .metric-score-huge {
            font-size: 2.1rem;
        }

        .metric-sub-label {
            font-size: 0.74rem;
        }

        .trust-pill-item {
            font-size: 0.72rem;
            padding: 5px 10px;
            gap: 6px;
        }

        .btn-review-filter {
            font-size: 0.76rem;
            padding: 6px 12px;
            gap: 5px;
        }

        .reviews-scroll-track {
            gap: 10px;
            --review-gap-half: 5px;
        }

        .feedback-card-modern {
            width: calc(100vw - 30px);
            max-width: 295px;
            padding: 15px 14px;
            border-radius: 14px;
        }

        .feedback-card-subject {
            font-size: 0.95rem;
        }

        .feedback-card-message {
            font-size: 0.78rem;
        }

        .parent-avatar-bubble {
            width: 32px;
            height: 32px;
            font-size: 0.82rem;
        }

        .parent-name-masked {
            font-size: 0.78rem;
        }
    }

    @media (max-width: 359px) {
        .parent-reviews-title {
            font-size: 1.45rem;
        }

        .parent-reviews-metric-bar {
            padding: 12px 10px;
        }

        .metric-score-huge {
            font-size: 1.85rem;
        }

        .trust-pill-item {
            font-size: 0.68rem;
            padding: 4px 8px;
        }

        .feedback-card-modern {
            width: calc(100vw - 20px);
            max-width: 265px;
            padding: 12px 10px;
            border-radius: 12px;
        }

        .feedback-card-subject {
            font-size: 0.9rem;
        }
    }

    /* ==========================================================================
       RESPONSIVE BREAKPOINTS
       ========================================================================== */
    @media (max-width: 1024px) {
        .services-programs-inner {
            grid-template-columns: 1fr;
            gap: 48px;
        }
    }

    @media (max-width: 768px) {
        .home-hero {
            min-height: auto;
            padding-top: calc(var(--navbar-height, 68px) + 16px);
            padding-bottom: 70px;
        }

        .hero-collage {
            inset: 0;
            background-image:
                linear-gradient(180deg, #ffffff 0%, rgba(255,255,255,0.88) 32%, rgba(255,255,255,0.4) 65%, rgba(255,255,255,0.94) 100%),
                linear-gradient(90deg, #ffffff 0%, rgba(255,255,255,0.94) 52%, rgba(255,255,255,0.22) 100%),
                url('{{ asset($cms['home.hero_image'] ?? 'images/hero-bg.png') }}');
            background-size: cover;
            background-position: center right;
            opacity: 1;
        }

        .hero-content-home {
            padding: 12px 16px 45px;
            max-width: 100%;
        }

        .hero-badge-outer {
            margin-bottom: 18px;
        }

        .hero-tag-pill {
            font-size: 0.74rem;
            padding: 5px 14px;
            gap: 6px;
        }

        .home-hero-title {
            font-size: clamp(2.05rem, 7.6vw, 2.7rem);
            line-height: 1.1;
            margin: 0 0 14px;
        }

        .home-hero-tagline {
            font-size: clamp(1.05rem, 3.8vw, 1.22rem);
            line-height: 1.35;
            margin: 0 0 18px;
        }

        .hero-verse-card {
            padding: 4px 0;
            gap: 12px;
            margin: 0 0 24px;
            border-radius: 0;
        }

        .hero-verse-text {
            font-size: 0.98rem;
            line-height: 1.4;
        }

        .hero-verse-cite {
            font-size: 0.86rem;
        }

        .hero-actions-home {
            flex-direction: column;
            gap: 12px;
            width: 100%;
        }

        .hero-actions-home .home-btn {
            width: 100%;
            justify-content: center;
        }

        .hero-wave {
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
        }

        .hero-wave-yellow {
            height: 95px !important;
        }

        .hero-wave-red {
            height: 75px !important;
        }

        .hero-wave-blue {
            height: 55px !important;
        }

        .program-grid-modern {
            grid-template-columns: 1fr;
        }

        .faith-band-modern {
            min-height: 100px;
            gap: 16px;
        }
    }

    @media (max-width: 380px) {
        .hero-content-home {
            padding: 8px 12px 38px;
        }

        .home-hero-title {
            font-size: 1.85rem;
        }

        .home-hero-tagline {
            font-size: 0.98rem;
        }

        .hero-tag-pill {
            font-size: 0.7rem;
            padding: 4px 10px;
        }

        .hero-verse-card {
            padding: 2px 0;
        }

        .home-btn {
            font-size: 0.95rem;
            min-height: 48px;
            padding: 0 18px;
        }
    }

    /* ==========================================================================
       CIRCULAR COMPANION EXPLORE DOCK (LEFT SIDE OF CHATBOT)
       ========================================================================== */
    html {
        scroll-behavior: smooth;
    }

    #student-hub,
    #announcements,
    #parent-feedback {
        scroll-margin-top: 96px;
    }

    /* Small Landscape Oval Launcher Button (Positioned to the left side of Chatbot) */
    .cca-explore-launcher {
        position: fixed;
        bottom: 34px; /* Centered vertically with 64px chatbot (24px bottom + (64 - 44)/2) */
        right: 100px; /* Positioned comfortably to the left side of Chatbot */
        height: 44px;
        padding: 0 16px 0 14px;
        border-radius: 9999px; /* True landscape oval / pill shape */
        background: #07095a;
        border: 2px solid var(--cca-gold, #ffde1b);
        color: #ffde1b;
        cursor: pointer;
        box-shadow: 0 10px 26px rgba(20, 58, 145, 0.28), 0 4px 12px rgba(184, 146, 46, 0.32);
        z-index: 9998;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: transform 0.28s cubic-bezier(0.34, 1.4, 0.64, 1), 
                    box-shadow 0.28s ease, 
                    background-color 0.25s ease, 
                    border-color 0.25s ease;
        outline: none;
        user-select: none;
        white-space: nowrap;
    }

    .cca-explore-launcher:hover {
        transform: scale(1.05) translateY(-2px);
        background: #143a91;
        border-color: #ffe653;
        box-shadow: 0 14px 32px rgba(20, 58, 145, 0.38), 0 6px 18px rgba(184, 146, 46, 0.45);
        color: #ffffff;
    }

    .cca-explore-launcher:active {
        transform: scale(0.96);
    }

    .cca-explore-launcher.is-active {
        background: #143a91;
        border-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(255, 222, 27, 0.45), 0 12px 28px rgba(20, 58, 145, 0.35);
        color: #ffffff;
    }

    .cca-explore-launcher .launcher-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.3s ease;
    }

    .cca-explore-launcher:hover .launcher-icon,
    .cca-explore-launcher.is-active .launcher-icon {
        transform: rotate(45deg);
    }

    .cca-explore-launcher .launcher-text {
        font-family: 'Outfit', sans-serif;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        line-height: 1;
        color: currentColor;
    }

    .cca-explore-launcher .launcher-arrow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        opacity: 0.85;
        transition: transform 0.25s ease;
    }

    .cca-explore-launcher.is-active .launcher-arrow {
        transform: rotate(180deg);
    }

    .cca-explore-launcher .launcher-pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulseGreen 2s infinite;
        flex-shrink: 0;
    }

    @keyframes pulseGreen {
        0% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        }
    }

    /* Floating Menu Popover */
    .cca-side-dock {
        position: fixed;
        right: 24px;
        bottom: 98px;
        z-index: 9998;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 2px solid rgba(7, 9, 90, 0.14);
        border-radius: 20px;
        padding: 12px 10px;
        box-shadow: 0 20px 48px rgba(7, 9, 90, 0.22), 0 4px 12px rgba(7, 9, 90, 0.08);
        display: flex;
        flex-direction: column;
        gap: 6px;
        width: 220px;
        transform-origin: bottom right;
        transition: transform 0.3s cubic-bezier(0.34, 1.4, 0.64, 1), 
                    opacity 0.25s ease,
                    visibility 0.25s ease;
        user-select: none;
    }

    .cca-side-dock:hover {
        box-shadow: 0 24px 54px rgba(7, 9, 90, 0.26);
    }

    .cca-side-dock.is-collapsed {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: scale(0.85) translateY(16px);
    }

    /* Header & Close Button */
    .side-dock-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 6px 8px 8px;
        border-bottom: 1.5px solid rgba(7, 9, 90, 0.08);
        margin-bottom: 2px;
    }

    .side-dock-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #07095a;
    }

    .side-dock-toggle-btn {
        width: 24px;
        height: 24px;
        border-radius: 8px;
        border: 1px solid rgba(7, 9, 90, 0.12);
        background: #f1f5f9;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        padding: 0;
    }

    .side-dock-toggle-btn:hover {
        background: #fee2e2;
        color: #cf0707;
        border-color: #cf0707;
        transform: scale(1.08);
    }

    /* Content & Buttons */
    .side-dock-content {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .side-dock-buttons {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .side-dock-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px 8px 8px;
        border-radius: 14px;
        background: transparent;
        border: 1.5px solid transparent;
        color: #07095a;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        text-align: left;
        white-space: nowrap;
        outline: none;
        width: 100%;
        box-sizing: border-box;
    }

    .side-dock-btn:hover {
        background: #f1f5f9;
        border-color: rgba(7, 9, 90, 0.1);
        transform: translateX(-2px);
    }

    .dock-btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.22s ease, background 0.22s ease;
    }

    .dock-btn-icon.icon-navy {
        background: #e0e7ff;
        color: #07095a;
    }

    .dock-btn-icon.icon-red {
        background: #fee2e2;
        color: #cf0707;
    }

    .dock-btn-icon.icon-yellow {
        background: #fef3c7;
        color: #b45309;
    }

    .dock-btn-icon.icon-top {
        background: #f1f5f9;
        color: #07095a;
    }

    .side-dock-btn:hover .dock-btn-icon {
        transform: scale(1.1);
    }

    .dock-btn-label {
        font-weight: 800;
        letter-spacing: -0.01em;
        line-height: 1;
    }

    .side-dock-btn.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.25);
    }

    .side-dock-btn.active .dock-btn-icon.icon-navy {
        background: #143a91;
        color: #ffde1b;
    }

    .side-dock-btn.active .dock-btn-icon.icon-red {
        background: #cf0707;
        color: #ffffff;
    }

    .side-dock-btn.active .dock-btn-icon.icon-yellow {
        background: #f59e0b;
        color: #ffffff;
    }

    .side-dock-divider {
        height: 1px;
        background: rgba(7, 9, 90, 0.08);
        margin: 2px 4px;
    }

    .side-dock-btn.dock-btn-top {
        color: #64748b;
        padding: 6px 12px 6px 8px;
    }

    .side-dock-btn.dock-btn-top:hover {
        color: #07095a;
        background: #f8fafc;
    }

    /* Mobile / Responsive behavior */
    @media (max-width: 768px) {
        .cca-explore-launcher {
            height: 38px;
            padding: 0 12px 0 10px;
            right: 84px;
            bottom: 27px; /* Centered with 56px chatbot at bottom: 18px (18 + (56-38)/2) */
            gap: 6px;
        }

        .cca-explore-launcher .launcher-icon svg {
            width: 15px !important;
            height: 15px !important;
        }

        .cca-explore-launcher .launcher-text {
            font-size: 0.74rem;
        }

        .cca-explore-launcher .launcher-arrow svg {
            width: 12px !important;
            height: 12px !important;
        }

        .cca-side-dock {
            right: 18px;
            bottom: 84px;
            width: calc(100vw - 36px);
            max-width: 240px;
        }
    }
</style>

<div class="cca-home">
    <!-- Hero Section -->
    <section class="home-hero" id="hero">
        <div class="hero-collage"></div>
        <div class="hero-wave hero-wave-yellow"></div>
        <div class="hero-wave hero-wave-red"></div>
        <div class="hero-wave hero-wave-blue"></div>

        @php
            $rawSubtitle = $cms['home.hero_subtitle'] ?? "We do what we love, we love what we do\n“And Jesus grew in wisdom and stature, and in favor with God and men.”\n— Luke 2:52 —";
            $subtitleLines = array_values(array_filter(array_map('trim', explode("\n", $rawSubtitle))));
            $heroTagline = $subtitleLines[0] ?? 'We do what we love, we love what we do.';
            $heroVerseQuote = $subtitleLines[1] ?? ($cms['general.bible_verse'] ?? '“And Jesus grew in wisdom and stature, and in favor with God and men.”');
            $heroVerseCite = $subtitleLines[2] ?? ($cms['general.bible_ref'] ?? 'Luke 2:52');
            $heroVerseCite = trim($heroVerseCite, "— -–\t\n\r\0\x0B");
        @endphp
        <div class="container" style="position:relative; z-index:5;">
            <div class="hero-content-home">
                <!-- DepEd Recognized Badge with Red, Gold, Blue Rotating Glow -->
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-tag-pill">
                            <span class="dot"></span>
                            <span data-cms-key="home.hero_badge">{{ $cms['home.hero_badge'] ?? 'Christ-Centered • DepEd Recognized' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Main School Heading -->
                <h1 class="home-hero-title" data-cms-key="home.hero_title">{{ $cms['home.hero_title'] ?? 'Christ Centered Academy of Lipa City Inc.' }}</h1>

                <!-- Tagline Subheading -->
                <p class="home-hero-tagline" data-cms-key="home.hero_subtitle">{{ $heroTagline }}</p>

                <!-- Glassmorphism Bible Verse Card with Gold Accent Bar -->
                <div class="hero-verse-card">
                    <div class="hero-verse-bar" aria-hidden="true"></div>
                    <div class="hero-verse-body">
                        <blockquote class="hero-verse-text">
                            &ldquo;{{ trim($heroVerseQuote, "“”\" ") }}&rdquo;
                        </blockquote>
                        <cite class="hero-verse-cite">&mdash; {{ $heroVerseCite }}</cite>
                    </div>
                </div>

                <!-- Action CTA Buttons -->
                <div class="hero-actions-home">
                    <a href="{{ route('about') }}" class="home-btn home-btn-primary" data-cms-key="home.hero_btn_about">
                        <i data-lucide="graduation-cap" class="btn-icon-start"></i>
                        <span class="btn-label">{{ $cms['home.hero_btn_about'] ?? 'About Our School' }}</span>
                        <i data-lucide="arrow-right" class="btn-arrow"></i>
                    </a>
                    <a href="{{ route('programs') }}" class="home-btn home-btn-outline" data-cms-key="home.hero_btn_programs">
                        <i data-lucide="book-open" class="btn-icon-start"></i>
                        <span class="btn-label">{{ $cms['home.hero_btn_programs'] ?? 'Explore Programs' }}</span>
                        <i data-lucide="arrow-right" class="btn-arrow"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Student Hub & Academic Programs Display -->
    <section class="services-programs" id="hub-and-programs">
        <div class="services-programs-inner">
            <!-- Left: Student Hub Services -->
            <div id="student-hub">
                <div class="home-section-title-wrap">
                    <div class="section-icon-badge">
                        <i data-lucide="compass" style="width:20px;height:20px;"></i>
                    </div>
                    <h2 class="home-section-title" data-cms-key="home.hub_title">{{ $cms['home.hub_title'] ?? 'Student Hub' }}</h2>
                </div>

                <div class="hub-list">
                    <a href="{{ route('handbook') }}" class="hub-card-modern" style="--hub-accent:#07095a; --hub-tile-bg:#07095a; --hub-tile-color:#ffde1b; --hub-tag-bg:rgba(7,9,90,0.08);">
                        <div class="hub-card-icon-tile">
                            <i data-lucide="book-marked" style="width:24px;height:24px;"></i>
                        </div>
                        <div class="hub-card-content">
                            <span class="hub-card-tag" data-cms-key="home.hub_card1_tag">{{ $cms['home.hub_card1_tag'] ?? 'Student Guidelines' }}</span>
                            <div class="hub-card-title" data-cms-key="home.hub_card1_title">{{ $cms['home.hub_card1_title'] ?? 'Student Handbook' }}</div>
                            <p class="hub-card-desc" data-cms-key="home.hub_card1_desc">{{ $cms['home.hub_card1_desc'] ?? 'Code of discipline, academic standards & school rules.' }}</p>
                        </div>
                        <div class="hub-card-arrow">
                            <i data-lucide="chevron-right" style="width:18px;height:18px;"></i>
                        </div>
                    </a>

                    <button type="button" class="hub-card-modern" id="openSchoolCalendarBtn" style="--hub-accent:#cf0707; --hub-tile-bg:#cf0707; --hub-tile-color:#ffffff; --hub-tag-bg:rgba(207,7,7,0.08);">
                        <div class="hub-card-icon-tile">
                            <i data-lucide="calendar" style="width:24px;height:24px;"></i>
                        </div>
                        <div class="hub-card-content">
                            <span class="hub-card-tag" data-cms-key="home.hub_card2_tag" style="color:#cf0707; background:rgba(207,7,7,0.08); border-color:#cf0707;">{{ $cms['home.hub_card2_tag'] ?? 'Schedule & Events' }}</span>
                            <div class="hub-card-title" data-cms-key="home.hub_card2_title">{{ $cms['home.hub_card2_title'] ?? 'School Calendar' }}</div>
                            <p class="hub-card-desc" data-cms-key="home.hub_card2_desc">{{ $cms['home.hub_card2_desc'] ?? 'Official holiday schedules, quarterly exams & school activities.' }}</p>
                        </div>
                        <div class="hub-card-arrow">
                            <i data-lucide="calendar-days" style="width:18px;height:18px;"></i>
                        </div>
                    </button>

                    <a href="{{ route('admissions') }}" class="hub-card-modern" style="--hub-accent:#b45309; --hub-tile-bg:#ffde1b; --hub-tile-color:#07095a; --hub-tag-bg:rgba(255,222,27,0.25);">
                        <div class="hub-card-icon-tile">
                            <i data-lucide="clipboard-list" style="width:24px;height:24px;"></i>
                        </div>
                        <div class="hub-card-content">
                            <span class="hub-card-tag" data-cms-key="home.hub_card3_tag" style="color:#92400e; background:rgba(255,222,27,0.25); border-color:#f59e0b;">{{ $cms['home.hub_card3_tag'] ?? 'Admissions' }}</span>
                            <div class="hub-card-title" data-cms-key="home.hub_card3_title">{{ $cms['home.hub_card3_title'] ?? 'Enrollment Guidelines' }}</div>
                            <p class="hub-card-desc" data-cms-key="home.hub_card3_desc">{{ $cms['home.hub_card3_desc'] ?? 'Requirements, tuition rates & registration steps.' }}</p>
                        </div>
                        <div class="hub-card-arrow">
                            <i data-lucide="chevron-right" style="width:18px;height:18px;"></i>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Right: Academic Programs Visual Display (Pure Design, Not Buttons) -->
            <div id="academics">
                <div class="home-section-title-wrap">
                    <div class="section-icon-badge" style="background:#cf0707; color:#ffffff;">
                        <i data-lucide="layers" style="width:20px;height:20px;"></i>
                    </div>
                    <h2 class="home-section-title" data-cms-key="home.programs_title">{{ $cms['home.programs_title'] ?? 'Academic Programs' }}</h2>
                </div>

                <div class="program-grid-modern">
                    <div class="program-card-modern prog-red">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">K</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_k_title">{{ $cms['home.prog_k_title'] ?? 'Kindergarten' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_k_sub">{{ $cms['home.prog_k_sub'] ?? 'Early Childhood' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_k_pill">{{ $cms['home.prog_k_pill'] ?? 'Kinder' }}</span>
                    </div>

                    <div class="program-card-modern prog-blue">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G1</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g1_title">{{ $cms['home.prog_g1_title'] ?? 'Grade 1' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g1_sub">{{ $cms['home.prog_g1_sub'] ?? 'Primary Level' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g1_pill">{{ $cms['home.prog_g1_pill'] ?? 'Elementary' }}</span>
                    </div>

                    <div class="program-card-modern prog-yellow">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G2</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g2_title">{{ $cms['home.prog_g2_title'] ?? 'Grade 2' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g2_sub">{{ $cms['home.prog_g2_sub'] ?? 'Primary Level' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g2_pill">{{ $cms['home.prog_g2_pill'] ?? 'Elementary' }}</span>
                    </div>

                    <div class="program-card-modern prog-blue">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G3</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g3_title">{{ $cms['home.prog_g3_title'] ?? 'Grade 3' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g3_sub">{{ $cms['home.prog_g3_sub'] ?? 'Primary Level' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g3_pill">{{ $cms['home.prog_g3_pill'] ?? 'Elementary' }}</span>
                    </div>

                    <div class="program-card-modern prog-red">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G4</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g4_title">{{ $cms['home.prog_g4_title'] ?? 'Grade 4' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g4_sub">{{ $cms['home.prog_g4_sub'] ?? 'Intermediate Level' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g4_pill">{{ $cms['home.prog_g4_pill'] ?? 'Elementary' }}</span>
                    </div>

                    <div class="program-card-modern prog-yellow">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G5</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g5_title">{{ $cms['home.prog_g5_title'] ?? 'Grade 5' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g5_sub">{{ $cms['home.prog_g5_sub'] ?? 'Intermediate Level' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g5_pill">{{ $cms['home.prog_g5_pill'] ?? 'Elementary' }}</span>
                    </div>

                    <div class="program-card-modern program-card-centered">
                        <div class="prog-card-left">
                            <div class="prog-badge-num">G6</div>
                            <div>
                                <div class="prog-title" data-cms-key="home.prog_g6_title">{{ $cms['home.prog_g6_title'] ?? 'Grade 6 • Graduating Batch' }}</div>
                                <span class="prog-subtitle" data-cms-key="home.prog_g6_sub">{{ $cms['home.prog_g6_sub'] ?? 'Elementary Completer' }}</span>
                            </div>
                        </div>
                        <span class="prog-status-pill" data-cms-key="home.prog_g6_pill">{{ $cms['home.prog_g6_pill'] ?? 'DepEd Certified' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Faith Band -->
    <section class="faith-band-modern" id="faith-values">
        <div class="faith-divider-line"></div>
        <h3 class="faith-band-title">
            {{ $cms['general.hero_badge'] ?? $cms['home.hero_badge'] ?? 'Faith • Excellence • Love' }}
        </h3>
        <div class="faith-divider-line"></div>
    </section>

    <!-- Announcements & Updates (Automated Left-to-Right Carousel) -->
    <section class="home-announcements" id="announcements">
        <div class="announcements-container">
            <div class="announcements-header">
                <div class="announcements-tag">
                    <i data-lucide="megaphone" style="width:14px;height:14px;"></i>
                    <span data-cms-key="home.announcements_tag">{{ $cms['home.announcements_tag'] ?? 'Official Bulletins' }}</span>
                </div>
                <h2 class="announcements-title" data-cms-key="home.announcements_title">{{ $cms['home.announcements_title'] ?? 'Announcements & Updates' }}</h2>
                <p class="announcements-subtitle" data-cms-key="home.announcements_subtitle">{{ $cms['home.announcements_subtitle'] ?? 'Stay informed with the latest school news, bulletins, and event updates.' }}</p>
            </div>

            @if($announcements->count() > 0)
                @php
                    $rawCount = $announcements->count();
                    $baseList = $announcements;
                    if ($rawCount < 4) {
                        $baseList = $announcements->concat($announcements);
                    }
                    // Triplicate to guarantee left and right cards are always present
                    $carouselItems = $baseList->concat($baseList)->concat($baseList);
                    $originalTotal = $baseList->count();
                @endphp
                <div class="announcement-carousel-wrapper" id="announcementCarousel" data-original-total="{{ $originalTotal }}">
                    {{-- Floating Side Arrows (Desktop & Tablet) --}}
                    <button type="button" class="carousel-side-nav prev" id="carouselSidePrev" aria-label="Previous announcement">
                        <i data-lucide="chevron-left" style="width:22px;height:22px;"></i>
                    </button>
                    <button type="button" class="carousel-side-nav next" id="carouselSideNext" aria-label="Next announcement">
                        <i data-lucide="chevron-right" style="width:22px;height:22px;"></i>
                    </button>

                    {{-- Viewport & Track (Spotlight Center Focus with Blurred Left/Right Wings) --}}
                    <div class="announcement-carousel-viewport" id="carouselViewport">
                        <div class="announcement-carousel-track" id="carouselTrack">
                            @foreach($carouselItems as $index => $announcement)
                                @php
                                    $chipClasses = ['chip-yellow', 'chip-red', 'chip-blue'];
                                    $chipClass = $chipClasses[$index % 3];
                                    $pubDate = $announcement->published_at ?? $announcement->created_at;
                                    $isInitialFocus = ($index === $originalTotal);
                                    $isInitialLeft = ($index === $originalTotal - 1);
                                    $isInitialRight = ($index === $originalTotal + 1);
                                    $stateClass = $isInitialFocus ? 'is-focused' : ($isInitialLeft ? 'is-left' : ($isInitialRight ? 'is-right' : ''));
                                @endphp
                                <div class="announcement-carousel-slide {{ $stateClass }}">
                                    <article class="announcement-card-modern {{ $chipClass }}">
                                        <div class="date-chip-modern">
                                            <small>{{ $pubDate ? $pubDate->format('M') : 'CCA' }}</small>
                                            <strong>{{ $pubDate ? $pubDate->format('j') : '' }}</strong>
                                        </div>
                                        <div class="announcement-info">
                                            <span class="announcement-audience-tag">
                                                {{ $announcement->target_audience === 'all' ? 'All Campus' : ucfirst($announcement->target_audience) }}
                                            </span>
                                            <h4 class="announcement-title-modern">{{ $announcement->title }}</h4>
                                            @if($announcement->content)
                                                <p class="announcement-desc-modern">
                                                    {{ Str::limit(strip_tags($announcement->content), 105) }}
                                                </p>
                                            @endif
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Bottom Controls --}}
                    <div class="carousel-controls-bottom">
                        <div class="carousel-nav-group">
                            <button type="button" class="carousel-btn-nav prev" id="carouselBottomPrev" aria-label="Previous announcement">
                                <i data-lucide="chevron-left" style="width:16px;height:16px;"></i>
                            </button>
                            <div class="carousel-indicators" id="carouselIndicators"></div>
                            <button type="button" class="carousel-btn-nav next" id="carouselBottomNext" aria-label="Next announcement">
                                <i data-lucide="chevron-right" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                        <div class="carousel-autoplay-badge" id="carouselAutoplayBadge">
                            <span class="autoplay-pulse"></span>
                            <span class="autoplay-text">Continuous Auto-Focus Stream</span>
                        </div>
                    </div>
                </div>
            @else
                <div style="text-align: center; padding: 48px 24px; background: white; border-radius: 18px; border: 2px solid rgba(7, 9, 90, 0.12);">
                    <i data-lucide="bell-off" style="width:40px;height:40px; color:#143a91; margin-bottom:10px;"></i>
                    <p style="color:#07095a; margin:0; font-weight:700;">No published announcements available at this time.</p>
                </div>
            @endif

            <div class="announcements-action-wrapper">
                <a href="{{ route('announcements') }}" class="btn-view-all-announcements" data-cms-key="home.announcements_btn">
                    <span>{{ $cms['home.announcements_btn'] ?? 'View All Announcements' }}</span>
                    <i data-lucide="arrow-right" style="width:18px;height:18px;"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Parent Feedback & Star Ratings Section (Directly under Announcements) -->
    <section class="home-parent-reviews" id="parent-feedback">
        <div class="parent-reviews-container">
            <div class="parent-reviews-header">
                <div class="parent-reviews-tag">
                    <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
                    <span data-cms-key="home.reviews_tag">{{ $cms['home.reviews_tag'] ?? 'Transparent Community Feedback' }}</span>
                </div>
                <h2 class="parent-reviews-title" data-cms-key="home.reviews_title">{{ $cms['home.reviews_title'] ?? 'What Our Parents Say' }}</h2>
                <p class="parent-reviews-subtitle" data-cms-key="home.reviews_subtitle">{{ $cms['home.reviews_subtitle'] ?? 'Authentic commendations, suggestions, and constructive concerns from our active Christ-Centered Academy families.' }}</p>
            </div>

            @if(isset($parentReviews) && $parentReviews->count() > 0)
                <!-- Trust Metric Banner (Only displayed if ratings exist) -->
                @if(!empty($averageRating) && $averageRating > 0)
                <div class="parent-reviews-metric-bar">
                    <div class="metric-rating-cluster">
                        <div class="metric-score-huge">{{ number_format($averageRating, 1) }}</div>
                        <div class="metric-stars-box">
                            <div class="metric-stars-row">
                                @for($i = 1; $i <= 5; $i++)
                                    <i data-lucide="star" style="width:20px;height:20px; color: {{ $i <= round($averageRating) ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $i <= round($averageRating) ? '#ffde1b' : 'none' }};"></i>
                                @endfor
                            </div>
                            <div class="metric-sub-label">Authentic Parent Rating ({{ $totalReviewsCount }} {{ Str::plural('Evaluation', $totalReviewsCount) }})</div>
                        </div>
                    </div>

                    <div class="metric-trust-pills">
                        <div class="trust-pill-item">
                            <i data-lucide="shield-check" style="width:16px;height:16px;color:#16a34a;"></i>
                            <span data-cms-key="home.trust_pill_1">{{ $cms['home.trust_pill_1'] ?? '100% DepEd & PEAC Standards' }}</span>
                        </div>
                        @if($positivePercent !== null)
                        <div class="trust-pill-item">
                            <i data-lucide="smile" style="width:16px;height:16px;color:#f59e0b;"></i>
                            <span>{{ $positivePercent }}% Positive Satisfaction</span>
                        </div>
                        @endif
                        <div class="trust-pill-item">
                            <i data-lucide="eye" style="width:16px;height:16px;color:#07095a;"></i>
                            <span data-cms-key="home.trust_pill_2">{{ $cms['home.trust_pill_2'] ?? '100% Public Transparency & Open Feedback' }}</span>
                        </div>
                    </div>
                </div>
                @endif

                @if($parentReviews->count() > 1)
                <!-- Community Transparency Filter Controls -->
                <div class="reviews-filter-bar">
                    <button type="button" class="btn-review-filter active" onclick="filterReviewCards('all', this)">
                        <i data-lucide="layers" style="width:14px;height:14px;"></i>
                        <span>All Voices ({{ $parentReviews->count() }})</span>
                    </button>
                    @if($parentReviews->where('rating', '>=', 4)->count() > 0)
                    <button type="button" class="btn-review-filter" onclick="filterReviewCards('positive', this)">
                        <i data-lucide="star" style="width:14px;height:14px;color:#f59e0b;fill:#ffde1b;"></i>
                        <span>4★–5★ Commendations ({{ $parentReviews->where('rating', '>=', 4)->count() }})</span>
                    </button>
                    @endif
                    @if($parentReviews->where('rating', '<=', 3)->count() > 0)
                    <button type="button" class="btn-review-filter" onclick="filterReviewCards('critical', this)">
                        <i data-lucide="alert-circle" style="width:14px;height:14px;color:#dc2626;"></i>
                        <span>Concerns & Improvements ({{ $parentReviews->where('rating', '<=', 3)->count() }})</span>
                    </button>
                    @endif
                </div>
                @endif

                <!-- Automated Scrolling Ticker of Anonymous Parent Testimonials -->
                @php
                    $reviewCount = $parentReviews->count();
                    $isAutoScroll = $reviewCount > 3;
                    // Duplicate reviews track for seamless continuous loop marquee only when auto-scrolling (> 3)
                    $tickerReviews = $isAutoScroll ? $parentReviews->concat($parentReviews) : $parentReviews;
                @endphp
                <div class="reviews-carousel-wrapper {{ $isAutoScroll ? 'is-auto-scroll' : 'is-centered' }}" id="reviewsCarouselWrapper">
                    @if($isAutoScroll)
                        {{-- Floating Side Arrows (Desktop & Tablet) --}}
                        <button type="button" class="review-side-nav prev" id="reviewSidePrev" aria-label="Previous feedback">
                            <i data-lucide="chevron-left" style="width:22px;height:22px;"></i>
                        </button>
                        <button type="button" class="review-side-nav next" id="reviewSideNext" aria-label="Next feedback">
                            <i data-lucide="chevron-right" style="width:22px;height:22px;"></i>
                        </button>
                    @endif

                    <div class="reviews-scroll-outer {{ $isAutoScroll ? 'is-auto-scroll' : 'is-centered' }}" id="reviewsScrollOuter" title="{{ $isAutoScroll ? 'Swipe or tap to explore parent feedback' : 'Parent feedback' }}">
                        <div class="reviews-scroll-track {{ $isAutoScroll ? 'is-auto-scroll' : 'is-centered' }} {{ $reviewCount === 1 ? 'is-single' : '' }}" id="reviewsScrollTrack">
                            @foreach($tickerReviews as $review)
                                @php
                                    $hasRating = !empty($review->rating);
                                    $ratingStars = (int) ($review->rating ?? 0);
                                    $catName = $review->category ?? 'General';
                                    $maskedName = $review->masked_parent_name;
                                    $firstInitial = mb_substr($maskedName, 0, 1);
                                    $isConcern = $hasRating && $ratingStars <= 2;
                                    $isSuggestion = $hasRating && $ratingStars == 3;
                                @endphp
                                <div class="feedback-card-modern {{ $isConcern ? 'card-concern' : '' }}" data-rating-group="{{ $hasRating && $ratingStars >= 4 ? 'positive' : 'critical' }}" style="{{ $isConcern ? 'border-left: 4px solid #ef4444;' : ($isSuggestion ? 'border-left: 4px solid #f59e0b;' : '') }}">
                                    <div>
                                        <div class="feedback-card-header">
                                            @if($hasRating)
                                                 <div class="card-stars-row">
                                                    @for($s = 1; $s <= 5; $s++)
                                                        <i data-lucide="star" style="width:14px;height:14px; color: {{ $s <= $ratingStars ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $s <= $ratingStars ? '#ffde1b' : 'none' }};"></i>
                                                    @endfor
                                                    <span style="font-size:0.75rem; font-weight:800; color: {{ $isConcern ? '#dc2626' : '#b45309' }}; margin-left:4px;">{{ number_format($ratingStars, 1) }}</span>
                                                </div>
                                            @else
                                                <div class="card-stars-row">
                                                    <span style="font-size:0.75rem; font-weight:800; color: #64748b;">Community Voice</span>
                                                </div>
                                            @endif
                                            <div style="display:flex; align-items:center; gap:6px;">
                                                @if($isConcern)
                                                    <span class="card-category-pill pill-concern">Concern</span>
                                                @elseif($isSuggestion)
                                                    <span class="card-category-pill pill-suggestion">Suggestion</span>
                                                @endif
                                                <span class="card-category-pill">{{ $catName }}</span>
                                            </div>
                                        </div>
                                        <h4 class="feedback-card-subject">{{ $review->subject }}</h4>
                                        <p class="feedback-card-message">"{{ Str::limit(strip_tags($review->message), 140) }}"</p>

                                        @if($review->admin_remarks)
                                            <div class="card-admin-action">
                                                <div class="admin-action-head">
                                                    <i data-lucide="shield-check" style="width:12px;height:12px;color:#16a34a;"></i>
                                                    <span>CCA Action Taken</span>
                                                </div>
                                                <p class="admin-action-body">"{{ Str::limit($review->admin_remarks, 85) }}"</p>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="feedback-parent-footer">
                                        <div class="parent-meta-left">
                                            <div class="parent-avatar-bubble" style="{{ $isConcern ? 'background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%); color:#fff;' : '' }}">{{ $firstInitial }}</div>
                                            <div>
                                                <span class="parent-name-masked">{{ $maskedName }}</span>
                                                <span class="parent-verified-tag">
                                                    <i data-lucide="check-circle" style="width:11px;height:11px;color:#16a34a;"></i>
                                                    Verified Parent
                                                </span>
                                            </div>
                                        </div>
                                        <div style="text-align:right;">
                                            @if($review->status === 'resolved')
                                                <span class="card-resolution-pill resolved">
                                                    <i data-lucide="check-check" style="width:10px;height:10px;"></i>
                                                    Resolved
                                                </span>
                                            @elseif($review->status === 'reviewed')
                                                <span class="card-resolution-pill reviewing">
                                                    <i data-lucide="clock" style="width:10px;height:10px;"></i>
                                                    In Review
                                                </span>
                                            @endif
                                            <div class="parent-review-date" style="margin-top:2px;">{{ $review->created_at ? $review->created_at->format('M Y') : 'Recent' }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($isAutoScroll)
                        {{-- Bottom Controls --}}
                        <div class="reviews-controls-bottom">
                            <div class="reviews-nav-group">
                                <button type="button" class="review-btn-nav prev" id="reviewBottomPrev" aria-label="Previous feedback">
                                    <i data-lucide="chevron-left" style="width:16px;height:16px;"></i>
                                </button>
                                <button type="button" class="review-btn-nav next" id="reviewBottomNext" aria-label="Next feedback">
                                    <i data-lucide="chevron-right" style="width:16px;height:16px;"></i>
                                </button>
                            </div>
                            <div class="review-autoplay-badge" id="reviewAutoplayBadge">
                                <span class="autoplay-pulse"></span>
                                <span class="autoplay-text">Auto-sliding</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Direct CTA to Parent Portal -->
                <div class="parent-portal-cta-box">
                    <div class="portal-cta-text">
                        <h4 data-cms-key="home.reviews_cta_title">{{ $cms['home.reviews_cta_title'] ?? 'Are you an enrolled CCA Parent or Guardian?' }}</h4>
                        <p data-cms-key="home.reviews_cta_desc">{{ $cms['home.reviews_cta_desc'] ?? 'Your observations, suggestions, and feedback help us continuously elevate student learning and care.' }}</p>
                    </div>
                    <a href="{{ auth()->check() && auth()->user()->role === 'parent' ? route('parent.feedback.create') : route('login', ['portal' => 'parent']) }}" class="btn-submit-parent-review" data-cms-key="home.reviews_cta_btn">
                        <i data-lucide="message-square-plus" style="width:16px;height:16px;"></i>
                        <span>{{ $cms['home.reviews_cta_btn'] ?? 'Share Feedback in Parent Portal' }}</span>
                    </a>
                </div>
            @else
                <!-- No Parent Feedback Yet Empty State -->
                <div class="parent-feedback-empty-card">
                    <div class="empty-glow-orbit" aria-hidden="true">
                        <div class="empty-icon-shield">
                            <i data-lucide="message-square-heart" class="empty-main-icon" style="width:36px;height:36px;color:#ffde1b;"></i>
                        </div>
                    </div>

                    <div class="empty-star-row" aria-hidden="true">
                        @for($s = 1; $s <= 5; $s++)
                            <i data-lucide="star" style="width:20px;height:20px;color:#f59e0b;fill:#ffde1b;"></i>
                        @endfor
                    </div>

                    <div class="empty-state-badge">
                        <span class="empty-badge-dot"></span>
                        <span data-cms-key="home.reviews_empty_badge">{{ $cms['home.reviews_empty_badge'] ?? 'Community Voice Hub' }}</span>
                    </div>

                    <h3 class="empty-state-headline" data-cms-key="home.reviews_empty_title">{{ $cms['home.reviews_empty_title'] ?? 'No feedback yet' }}</h3>

                    <p class="empty-state-description" data-cms-key="home.reviews_empty_desc">
                        {{ $cms['home.reviews_empty_desc'] ?? 'We believe in complete transparency and open dialogue with our school families. As soon as enrolled parents and guardians share their commendations, observations, or suggestions through the Parent Portal, they will be proudly showcased here.' }}
                    </p>

                    <!-- Trust Pillars -->
                    <div class="empty-trust-grid">
                        <div class="empty-trust-item">
                            <div class="empty-trust-icon">
                                <i data-lucide="shield-check" style="width:18px;height:18px;color:#16a34a;"></i>
                            </div>
                            <div class="empty-trust-content">
                                <span class="empty-trust-title">100% Verified Families</span>
                                <span class="empty-trust-desc">Only authenticated CCA parents and guardians can evaluate</span>
                            </div>
                        </div>

                        <div class="empty-trust-item">
                            <div class="empty-trust-icon">
                                <i data-lucide="sparkles" style="width:18px;height:18px;color:#f59e0b;"></i>
                            </div>
                            <div class="empty-trust-content">
                                <span class="empty-trust-title">Direct School Action</span>
                                <span class="empty-trust-desc">Every piece of feedback is personally reviewed by administration</span>
                            </div>
                        </div>

                        <div class="empty-trust-item">
                            <div class="empty-trust-icon">
                                <i data-lucide="eye" style="width:18px;height:18px;color:#143a91;"></i>
                            </div>
                            <div class="empty-trust-content">
                                <span class="empty-trust-title">Public Transparency</span>
                                <span class="empty-trust-desc">Commendations and constructive inputs shared with privacy protected</span>
                            </div>
                        </div>
                    </div>

                    <div class="empty-action-wrapper">
                        <a href="{{ auth()->check() && auth()->user()->role === 'parent' ? route('parent.feedback.create') : route('login', ['portal' => 'parent']) }}" class="btn-empty-feedback-cta" data-cms-key="home.reviews_empty_btn">
                            <i data-lucide="message-square-plus" style="width:18px;height:18px;"></i>
                            <span>{{ $cms['home.reviews_empty_btn'] ?? 'Be the First to Share Feedback' }}</span>
                        </a>
                        <p class="empty-portal-hint">Are you an enrolled parent or guardian? Log in to your portal to submit feedback.</p>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>

<!-- Optional Collapsible 3-Section Explore Dock -->
@php
    $dockSections = [
        ['id' => 'student-hub', 'label' => 'Student Hub', 'icon' => 'book-marked', 'color' => 'icon-navy'],
        ['id' => 'announcements', 'label' => 'Announcements', 'icon' => 'megaphone', 'color' => 'icon-red'],
        ['id' => 'parent-feedback', 'label' => 'Feedbacks', 'icon' => 'star', 'color' => 'icon-yellow'],
    ];
@endphp
@include('partials.explore-dock', [
    'sections' => $dockSections
])

<!-- Official School Calendar Modal -->
<div id="schoolCalendarModal" class="school-calendar-modal-overlay" style="display: none;">
    <div class="school-calendar-modal-container">
        <div class="calendar-modal-header">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px; height:40px; font-size:1.2rem; display:inline-flex; align-items:center; justify-content:center; background:#ffde1b; color:#07095a; border-radius:12px; font-weight:900; box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                    📅
                </div>
                <div>
                    <h3 style="margin:0; font-family:'Outfit', sans-serif; font-weight:900; color:#07095a; font-size:1.3rem;">Official School Calendar</h3>
                    <small style="color:#143a91; font-weight:700;">Academic Year & Campus Event Schedule</small>
                </div>
            </div>
            <button type="button" class="calendar-modal-close" id="closeSchoolCalendarBtn">&times;</button>
        </div>
        <div class="calendar-modal-body">
            <div class="calendar-modal-legend">
                <span class="event-badge badge-holiday">Holiday</span>
                <span class="event-badge badge-exam">Exams</span>
                <span class="event-badge badge-inset">Orientation / Inset</span>
                <span class="event-badge badge-event">Event</span>
            </div>
            <div class="calendar-modal-events">
                @forelse($groupedEvents ?? [] as $month => $monthEvents)
                    <div class="modal-month-block">
                        <h4 class="modal-month-title">{{ $month }}</h4>
                        <div class="modal-event-list">
                            @foreach($monthEvents as $event)
                                <div class="modal-event-card">
                                    <div class="modal-event-dates">
                                        <strong>{{ $event->formatted_date_range }}</strong>
                                        @if($event->school_days_count > 0)
                                            <small>({{ $event->school_days_count }} School Day{{ $event->school_days_count > 1 ? 's' : '' }})</small>
                                        @endif
                                    </div>
                                    <div class="modal-event-content">
                                        <div class="modal-event-title">{{ $event->title }}</div>
                                        @if($event->description)
                                            <div class="modal-event-desc">{{ $event->description }}</div>
                                        @endif
                                    </div>
                                    <div class="modal-event-badge-col">
                                        @if($event->type === 'holiday')
                                            <span class="event-badge badge-holiday">Holiday</span>
                                        @elseif($event->type === 'exam')
                                            <span class="event-badge badge-exam">Exam</span>
                                        @elseif($event->type === 'inset')
                                            <span class="event-badge badge-inset">Inset</span>
                                        @else
                                            <span class="event-badge badge-event">Activity</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:32px; color:#143a91; font-weight:700;">No calendar events available at this time.</div>
                @endforelse
            </div>
        </div>
        <div class="calendar-modal-footer">
            <a href="{{ route('calendar') }}" class="btn-view-full-calendar">
                <span>View Full Calendar Page</span>
                <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
            </a>
            <button type="button" class="btn-close-calendar" id="closeSchoolCalendarFooterBtn">Close</button>
        </div>
    </div>
</div>

<style>
    /* Modal Styling Synchronized with Strict Blue, Yellow, Red Palette */
    .school-calendar-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(7, 9, 90, 0.72);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .school-calendar-modal-overlay.active {
        display: flex !important;
        opacity: 1;
        visibility: visible;
    }

    .school-calendar-modal-container {
        background: #ffffff;
        width: 100%;
        max-width: 840px;
        max-height: 85vh;
        border-radius: 20px;
        box-shadow: 0 25px 50px rgba(7, 9, 90, 0.35);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform: scale(0.95);
        transition: transform 0.25s ease;
        border: 2px solid #ffde1b;
    }

    .school-calendar-modal-overlay.active .school-calendar-modal-container {
        transform: scale(1);
    }

    .calendar-modal-header {
        padding: 20px 24px;
        background: #ffffff;
        border-bottom: 2px solid rgba(7, 9, 90, 0.12);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .calendar-modal-close {
        background: transparent;
        border: none;
        font-size: 1.8rem;
        line-height: 1;
        color: #07095a;
        cursor: pointer;
        transition: color 0.15s ease;
    }

    .calendar-modal-close:hover {
        color: #cf0707;
    }

    .calendar-modal-body {
        padding: 24px;
        overflow-y: auto;
        flex: 1;
    }

    .calendar-modal-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
        padding-bottom: 16px;
        border-bottom: 1.5px solid rgba(7, 9, 90, 0.1);
    }

    .event-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .badge-holiday { background: #fee2e2; color: #cf0707; border: 1.5px solid #cf0707; }
    .badge-exam { background: #e0e7ff; color: #07095a; border: 1.5px solid #07095a; }
    .badge-inset { background: #fef9c3; color: #b45309; border: 1.5px solid #f59e0b; }
    .badge-event { background: #eff6ff; color: #143a91; border: 1.5px solid #143a91; }

    .modal-month-block {
        margin-bottom: 24px;
    }

    .modal-month-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.15rem;
        font-weight: 900;
        color: #07095a !important;
        padding-bottom: 6px;
        border-bottom: 2.5px solid #ffde1b;
        margin-bottom: 14px;
        text-transform: uppercase;
    }

    .modal-event-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .modal-event-card {
        background: #ffffff;
        border: 1.5px solid rgba(7, 9, 90, 0.12);
        border-radius: 14px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: transform 0.2s ease;
    }

    .modal-event-card:hover {
        transform: translateY(-2px);
        border-color: #07095a;
    }

    .modal-event-dates {
        min-width: 140px;
        display: flex;
        flex-direction: column;
        font-size: 0.88rem;
    }

    .modal-event-dates strong {
        color: #07095a !important;
        font-weight: 900;
        font-size: 0.95rem;
    }

    .modal-event-dates small {
        color: #cf0707 !important;
        font-weight: 800;
    }

    .modal-event-content {
        flex: 1;
    }

    .modal-event-title {
        font-weight: 900;
        color: #07095a !important;
        font-size: 1rem;
    }

    .modal-event-desc {
        font-size: 0.86rem;
        color: #143a91 !important;
        font-weight: 500;
        margin-top: 2px;
        line-height: 1.45;
    }

    .calendar-modal-footer {
        padding: 16px 24px;
        background: #ffffff;
        border-top: 2px solid rgba(7, 9, 90, 0.12);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .btn-view-full-calendar {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff !important;
        font-weight: 900;
        font-size: 0.88rem;
        padding: 10px 22px;
        border-radius: 20px;
        border: 1.5px solid #ffde1b;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
        transition: transform 0.2s ease;
    }

    .btn-view-full-calendar:hover {
        transform: translateY(-2px);
        background: #cf0707;
        color: #ffde1b !important;
    }

    .btn-close-calendar {
        background: #ffffff;
        color: #07095a;
        font-weight: 900;
        font-size: 0.88rem;
        padding: 10px 22px;
        border-radius: 20px;
        border: 2px solid #07095a;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-close-calendar:hover {
        background: #07095a;
        color: #ffde1b;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('schoolCalendarModal');
        const openBtn = document.getElementById('openSchoolCalendarBtn');
        const closeBtn = document.getElementById('closeSchoolCalendarBtn');
        const closeFooterBtn = document.getElementById('closeSchoolCalendarFooterBtn');

        if (openBtn && modal) {
            openBtn.addEventListener('click', function(e) {
                e.preventDefault();
                modal.style.display = 'flex';
                // Trigger reflow for smooth opacity/visibility transition
                void modal.offsetHeight;
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        }

        function closeModal() {
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
                setTimeout(function() {
                    if (!modal.classList.contains('active')) {
                        modal.style.display = 'none';
                    }
                }, 250);
            }
        }

        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (closeFooterBtn) closeFooterBtn.addEventListener('click', closeModal);

        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('active')) {
                    closeModal();
                }
            });
        }

        // =========================================================================
        // ANNOUNCEMENT CAROUSEL ENGINE (RESPONSIVE, TOUCH-ENABLED, LEFT-TO-RIGHT)
        // =========================================================================
        const carouselWrapper = document.getElementById('announcementCarousel');
        const viewport = document.getElementById('carouselViewport');
        const track = document.getElementById('carouselTrack');
        const indicatorsWrap = document.getElementById('carouselIndicators');
        const autoplayBadge = document.getElementById('carouselAutoplayBadge');
        const sidePrevBtn = document.getElementById('carouselSidePrev');
        const sideNextBtn = document.getElementById('carouselSideNext');
        const bottomPrevBtn = document.getElementById('carouselBottomPrev');
        const bottomNextBtn = document.getElementById('carouselBottomNext');

        if (carouselWrapper && track && viewport) {
            const slides = track.querySelectorAll('.announcement-carousel-slide');
            const totalSlides = slides.length;
            const originalTotal = parseInt(carouselWrapper.getAttribute('data-original-total') || '0', 10) || totalSlides;
            
            // Start in the middle set so there are ALWAYS preceding (left) and succeeding (right) cards
            let currentIndex = originalTotal > 0 && totalSlides >= originalTotal * 2 ? originalTotal : 0;
            let autoPlayTimer = null;
            let isPaused = false;
            let isJumping = false;
            let interactionResumeTimer = null;
            const autoPlayInterval = 3800; // 3.8s per card

            function updateFocus(animate = true) {
                if (totalSlides === 0) return;

                if (!animate) {
                    track.classList.add('no-transition');
                } else {
                    track.classList.remove('no-transition');
                }

                // Spotlight the center slide, style flanking slides
                slides.forEach((slide, idx) => {
                    slide.classList.remove('is-focused', 'is-left', 'is-right');
                    if (idx === currentIndex) {
                        slide.classList.add('is-focused');
                    } else if (idx === currentIndex - 1) {
                        slide.classList.add('is-left');
                    } else if (idx === currentIndex + 1) {
                        slide.classList.add('is-right');
                    }
                });

                // Calculate exact center alignment
                const currentSlide = slides[currentIndex];
                if (currentSlide) {
                    const viewportWidth = viewport.offsetWidth;
                    const slideLeft = currentSlide.offsetLeft;
                    const slideWidth = currentSlide.offsetWidth;
                    const targetOffset = slideLeft - (viewportWidth - slideWidth) / 2;
                    track.style.transform = `translateX(-${targetOffset}px)`;
                }

                if (!animate) {
                    void track.offsetHeight;
                    requestAnimationFrame(() => {
                        track.classList.remove('no-transition');
                    });
                }

                renderIndicators();
            }

            // Seamless infinite wrap-around on transition end
            track.addEventListener('transitionend', (e) => {
                if (e.target !== track || isJumping) return;
                
                if (originalTotal > 0 && totalSlides >= originalTotal * 3) {
                    if (currentIndex >= originalTotal * 2) {
                        isJumping = true;
                        track.classList.add('no-transition');
                        currentIndex = originalTotal + (currentIndex % originalTotal);
                        updateFocus(false);
                        setTimeout(() => { isJumping = false; }, 40);
                    } else if (currentIndex < originalTotal) {
                        isJumping = true;
                        track.classList.add('no-transition');
                        currentIndex = originalTotal + (currentIndex % originalTotal);
                        updateFocus(false);
                        setTimeout(() => { isJumping = false; }, 40);
                    }
                }
            });

            function renderIndicators() {
                if (!indicatorsWrap) return;
                indicatorsWrap.innerHTML = '';
                const dotCount = Math.min(originalTotal, 10);
                const activeDotIdx = ((currentIndex % originalTotal) + originalTotal) % originalTotal;

                for (let i = 0; i < dotCount; i++) {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'carousel-dot' + (i === activeDotIdx ? ' active' : '');
                    dot.setAttribute('aria-label', `Focus announcement ${i + 1}`);
                    dot.addEventListener('click', (e) => {
                        e.stopPropagation();
                        currentIndex = (originalTotal > 0 && totalSlides >= originalTotal * 2) ? originalTotal + i : i;
                        updateFocus(true);
                        holdAutoplayTemporarily();
                    });
                    indicatorsWrap.appendChild(dot);
                }
            }

            function nextCard() {
                currentIndex++;
                updateFocus(true);
            }

            function prevCard() {
                currentIndex--;
                updateFocus(true);
            }

            function holdAutoplayTemporarily(ms = 5000) {
                pauseAutoplay();
                clearTimeout(interactionResumeTimer);
                interactionResumeTimer = setTimeout(() => {
                    resumeAutoplay();
                }, ms);
            }

            // Hook Prev & Next buttons
            if (sidePrevBtn) {
                sidePrevBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    prevCard();
                    holdAutoplayTemporarily();
                });
            }
            if (sideNextBtn) {
                sideNextBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    nextCard();
                    holdAutoplayTemporarily();
                });
            }
            if (bottomPrevBtn) {
                bottomPrevBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    prevCard();
                    holdAutoplayTemporarily();
                });
            }
            if (bottomNextBtn) {
                bottomNextBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    nextCard();
                    holdAutoplayTemporarily();
                });
            }

            function startContinuousAutoplay() {
                stopAutoplay();
                autoPlayTimer = setInterval(() => {
                    if (!isPaused && !isJumping) {
                        nextCard();
                    }
                }, autoPlayInterval);

                if (autoplayBadge) {
                    autoplayBadge.innerHTML = `
                        <span class="autoplay-pulse"></span>
                        <span class="autoplay-text">Continuous Auto-Focus Stream</span>
                    `;
                }
            }

            function stopAutoplay() {
                if (autoPlayTimer) {
                    clearInterval(autoPlayTimer);
                    autoPlayTimer = null;
                }
            }

            function pauseAutoplay() {
                isPaused = true;
                if (autoplayBadge) {
                    autoplayBadge.innerHTML = `
                        <span class="autoplay-pulse" style="background:#f59e0b; box-shadow:0 0 0 0 rgba(245, 158, 11, 0.7);"></span>
                        <span class="autoplay-text" style="color:#b45309;">Paused (Reading)</span>
                    `;
                }
            }

            function resumeAutoplay() {
                isPaused = false;
                if (autoplayBadge) {
                    autoplayBadge.innerHTML = `
                        <span class="autoplay-pulse"></span>
                        <span class="autoplay-text">Continuous Auto-Focus Stream</span>
                    `;
                }
            }

            // Clicking any neighboring slide directly focuses it in the middle
            slides.forEach((slide, idx) => {
                slide.addEventListener('click', () => {
                    if (currentIndex !== idx) {
                        currentIndex = idx;
                        updateFocus(true);
                        holdAutoplayTemporarily();
                    }
                });
            });

            // Smart Hover Pause on desktop
            carouselWrapper.addEventListener('mouseenter', pauseAutoplay);
            carouselWrapper.addEventListener('mouseleave', () => {
                clearTimeout(interactionResumeTimer);
                resumeAutoplay();
            });

            // Touch gesture support with vertical scroll immunity
            let touchStartX = 0;
            let touchStartY = 0;
            let touchEndX = 0;
            let touchEndY = 0;

            viewport.addEventListener('touchstart', (e) => {
                if (e.touches.length > 1) return;
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                pauseAutoplay();
            }, { passive: true });

            viewport.addEventListener('touchend', (e) => {
                touchEndX = e.changedTouches[0].clientX;
                touchEndY = e.changedTouches[0].clientY;
                const diffX = touchEndX - touchStartX;
                const diffY = touchEndY - touchStartY;

                // Only register as swipe if horizontal gesture is predominant
                if (Math.abs(diffX) > 36 && Math.abs(diffX) > Math.abs(diffY) * 1.25) {
                    if (diffX < 0) {
                        nextCard();
                    } else {
                        prevCard();
                    }
                }
                holdAutoplayTemporarily(4000);
            }, { passive: true });

            // Keyboard navigation when user interacts with carousel
            carouselWrapper.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight') {
                    nextCard();
                    holdAutoplayTemporarily();
                } else if (e.key === 'ArrowLeft') {
                    prevCard();
                    holdAutoplayTemporarily();
                }
            });

            // Resize Observer for flawless responsive re-centering on all screens
            if (window.ResizeObserver) {
                const ro = new ResizeObserver(() => {
                    updateFocus(false);
                });
                ro.observe(viewport);
            }

            // Fallback Window resize & orientation change handler
            let resizeDebounce = null;
            const handleResize = () => {
                clearTimeout(resizeDebounce);
                resizeDebounce = setTimeout(() => {
                    updateFocus(false);
                }, 60);
            };
            window.addEventListener('resize', handleResize);
            window.addEventListener('orientationchange', handleResize);

            // Initial immediate alignment and continuous autoplay
            updateFocus(false);
            window.addEventListener('load', () => updateFocus(false));
            startContinuousAutoplay();
        }

        // =========================================================================
        // PARENT REVIEWS CAROUSEL / CONTINUOUS STREAM ENGINE
        // =========================================================================
        const reviewsWrapper = document.getElementById('reviewsCarouselWrapper');
        const reviewsScrollOuter = document.getElementById('reviewsScrollOuter');
        const reviewsTrack = document.getElementById('reviewsScrollTrack');
        const reviewSidePrev = document.getElementById('reviewSidePrev');
        const reviewSideNext = document.getElementById('reviewSideNext');
        const reviewBottomPrev = document.getElementById('reviewBottomPrev');
        const reviewBottomNext = document.getElementById('reviewBottomNext');
        const reviewAutoplayBadge = document.getElementById('reviewAutoplayBadge');

        // Global filter function
        window.filterReviewCards = function(type, btn) {
            document.querySelectorAll('.btn-review-filter').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            const cards = document.querySelectorAll('.feedback-card-modern');
            cards.forEach(card => {
                const group = card.getAttribute('data-rating-group');
                if (type === 'all' || group === type) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
            if (reviewsTrack && reviewsTrack.classList.contains('is-auto-scroll')) {
                reviewsTrack.style.animation = 'none';
                void reviewsTrack.offsetWidth;
                reviewsTrack.style.animation = '';
            }
        };

        if (reviewsScrollOuter && reviewsTrack && reviewsTrack.classList.contains('is-auto-scroll')) {
            let reviewResumeTimer = null;

            function getReviewAnimation() {
                if (typeof reviewsTrack.getAnimations === 'function') {
                    const anims = reviewsTrack.getAnimations();
                    return anims.find(a => a.animationName === 'autoScrollReviews') || anims[0] || null;
                }
                return null;
            }

            function setBadgeState(isPaused) {
                if (!reviewAutoplayBadge) return;
                if (isPaused) {
                    reviewAutoplayBadge.innerHTML = `
                        <span class="autoplay-pulse" style="background:#f59e0b; box-shadow:0 0 0 0 rgba(245, 158, 11, 0.7);"></span>
                        <span class="autoplay-text" style="color:#b45309;">Paused (Reading)</span>
                    `;
                } else {
                    reviewAutoplayBadge.innerHTML = `
                        <span class="autoplay-pulse"></span>
                        <span class="autoplay-text">Auto-sliding</span>
                    `;
                }
            }

            function pauseReviews() {
                reviewsTrack.classList.add('is-paused');
                setBadgeState(true);
            }

            function resumeReviews() {
                reviewsTrack.classList.remove('is-paused');
                setBadgeState(false);
            }

            function holdReviewsPause(ms = 4500) {
                pauseReviews();
                clearTimeout(reviewResumeTimer);
                reviewResumeTimer = setTimeout(() => {
                    resumeReviews();
                }, ms);
            }

            // Smooth forward / backward nudge on Next / Prev controls
            function stepReviews(direction) {
                pauseReviews();
                const anim = getReviewAnimation();
                if (anim && typeof anim.currentTime === 'number') {
                    const stepDuration = 4500; // 4.5 seconds progress (~1 card width)
                    let newTime = anim.currentTime + (direction * stepDuration);
                    if (newTime < 0) newTime = 0;
                    anim.currentTime = newTime;
                }
                holdReviewsPause(4000);
            }

            if (reviewSidePrev) reviewSidePrev.addEventListener('click', (e) => { e.preventDefault(); stepReviews(-1); });
            if (reviewSideNext) reviewSideNext.addEventListener('click', (e) => { e.preventDefault(); stepReviews(1); });
            if (reviewBottomPrev) reviewBottomPrev.addEventListener('click', (e) => { e.preventDefault(); stepReviews(-1); });
            if (reviewBottomNext) reviewBottomNext.addEventListener('click', (e) => { e.preventDefault(); stepReviews(1); });

            // Desktop Hover Pause
            if (reviewsWrapper) {
                reviewsWrapper.addEventListener('mouseenter', () => {
                    clearTimeout(reviewResumeTimer);
                    pauseReviews();
                });
                reviewsWrapper.addEventListener('mouseleave', () => {
                    clearTimeout(reviewResumeTimer);
                    resumeReviews();
                });
            }

            // Mobile Touch Interaction with Swipe support and Reading Pause
            let rTouchStartX = 0;
            let rTouchStartY = 0;

            reviewsScrollOuter.addEventListener('touchstart', (e) => {
                if (e.touches && e.touches.length === 1) {
                    rTouchStartX = e.touches[0].clientX;
                    rTouchStartY = e.touches[0].clientY;
                }
                clearTimeout(reviewResumeTimer);
                pauseReviews();
            }, { passive: true });

            reviewsScrollOuter.addEventListener('touchend', (e) => {
                if (e.changedTouches && e.changedTouches.length === 1) {
                    const diffX = e.changedTouches[0].clientX - rTouchStartX;
                    const diffY = e.changedTouches[0].clientY - rTouchStartY;
                    if (Math.abs(diffX) > 35 && Math.abs(diffX) > Math.abs(diffY) * 1.2) {
                        // Horizontal swipe: finger right-to-left -> step next
                        if (diffX < 0) {
                            stepReviews(1);
                        } else {
                            stepReviews(-1);
                        }
                    }
                }
                holdReviewsPause(4500);
            }, { passive: true });
        }

        // Re-generate Lucide icons for new components
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
</script>
@endsection
