@extends('layouts.app')

@section('title', 'Announcements & Events | Christ Centered Academy of Lipa City, Inc.')
@section('meta_description', 'Stay informed with the latest official announcements, campus bulletins, academic notices, and upcoming school activities at Christ Centered Academy of Lipa City Inc.')

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => route('home'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Announcements & News',
            'item' => route('announcements'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       ANNOUNCEMENTS — CCA OFFICIAL BRAND DESIGN SYSTEM
       ========================================================= */
    :root {
        --cca-navy: #143a91;
        --cca-navy-dark: #0b2361;
        --cca-navy-deep: #07095a;
        --cca-gold: #ffde1b;
        --cca-gold-dark: #b8922e;
        --cca-gold-metallic: #d4a843;
        --cca-red: #e0130d;
        --cca-red-dark: #b30f0a;
        --cca-bg-soft: #f8fafc;
        --cca-bg-warm: #fdfbf7;
        --cca-border: #e2e8f0;
        --cca-border-gold: rgba(212, 168, 67, 0.35);
        --cca-card-shadow: 0 10px 30px -5px rgba(20, 58, 145, 0.07), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
        --cca-card-hover: 0 20px 35px -8px rgba(20, 58, 145, 0.14), 0 8px 12px -3px rgba(0, 0, 0, 0.05);
    }

    .announcements-page-wrapper {
        background-color: #ffffff;
        color: #334155;
        overflow-x: hidden;
    }

    /* ---------------------------------------------------------
       1. HERO SECTION
       --------------------------------------------------------- */
    .page-hero {
        min-height: 480px;
        padding-top: 96px;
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
            linear-gradient(90deg, #ffffff 0%, #ffffff 30%, rgba(255,255,255,0.85) 45%, rgba(20,58,145,0.45) 65%, rgba(20,58,145,0.85) 100%),
            linear-gradient(180deg, rgba(255,255,255,0) 40%, rgba(255,255,255,0.85) 100%),
            url('{{ asset('images/hero-bg.png') }}');
        background-size: cover;
        background-position: center right;
        z-index: 0;
        pointer-events: none;
    }

    .hero-wave {
        position: absolute;
        left: 32%;
        right: 0;
        bottom: 0;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        pointer-events: none;
        transition: all 0.3s ease;
    }

    .hero-wave-yellow {
        height: 140px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23ffde1b' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 2;
    }

    .hero-wave-red {
        height: 115px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23e0130d' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 3;
    }

    .hero-wave-blue {
        height: 90px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23143a91' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 4;
    }

    .hero-content-page {
        position: relative;
        z-index: 5;
        max-width: 760px;
        padding: 55px 28px 75px;
    }

    .hero-content-page .breadcrumb {
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .hero-content-page .breadcrumb a {
        color: var(--cca-navy);
        text-decoration: none;
        font-weight: 700;
        transition: color 0.2s ease;
    }

    .hero-content-page .breadcrumb a:hover {
        color: var(--cca-gold-dark);
        text-decoration: underline;
    }

    .hero-content-page .breadcrumb span {
        color: var(--cca-gold-dark);
        font-weight: 700;
    }

    .hero-content-page .breadcrumb span.separator {
        color: #94a3b8;
        font-weight: 600;
    }

    @property --glow-angle {
        syntax: '<angle>';
        initial-value: 0deg;
        inherits: false;
    }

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

    .hero-badge-pill {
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

    .hero-badge-pill span.dot {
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

    .hero-content-page h1 {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(2.4rem, 4.5vw, 3.8rem);
        line-height: 1.1;
        letter-spacing: -0.025em;
        margin: 0 0 16px;
        font-weight: 900;
    }

    .hero-tagline-quote {
        display: inline-block;
        color: #cf0707;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.1rem, 1.6vw, 1.35rem);
        font-weight: 800;
        margin-bottom: 18px;
        border-left: 4px solid #ffde1b;
        padding-left: 14px;
    }

    .hero-content-page p {
        color: #143a91;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.05rem, 1.4vw, 1.2rem);
        line-height: 1.6;
        margin: 0 0 28px;
        max-width: 660px;
        font-weight: 600;
    }

    .hero-action-group {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .hero-scroll-btn {
        min-height: 50px;
        padding: 0 28px;
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff !important;
        border: 2px solid #ffde1b;
        border-radius: 30px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.98rem;
        font-weight: 900;
        text-decoration: none;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.28);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .hero-scroll-btn:hover {
        background: #cf0707;
        border-color: #ffde1b;
        color: #ffde1b !important;
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(207, 7, 7, 0.35);
    }

    .hero-secondary-btn {
        min-height: 50px;
        padding: 0 24px;
        background: #ffffff;
        color: #07095a !important;
        border: 2px solid #07095a !important;
        border-radius: 30px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.1);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .hero-secondary-btn:hover {
        background: #07095a !important;
        color: #ffde1b !important;
        border-color: #07095a !important;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.25);
    }

    .hero-secondary-btn span,
    .hero-secondary-btn i {
        color: inherit !important;
        transition: color 0.2s ease;
    }

    .hero-secondary-btn:hover span,
    .hero-secondary-btn:hover i {
        color: #ffde1b !important;
    }

    /* ---------------------------------------------------------
       2. GLOBAL SECTION UTILITIES
       --------------------------------------------------------- */
    .section-spacing {
        padding: 75px 0;
    }

    .section-spacing-alt {
        padding: 75px 0;
        background: var(--cca-bg-soft);
    }

    .section-title-wrap {
        text-align: center;
        margin-bottom: 45px;
        position: relative;
    }

    .section-eyebrow {
        color: var(--cca-gold-dark);
        font-size: 0.85rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        margin-bottom: 8px;
        display: block;
    }

    .section-heading {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.85rem, 3vw, 2.4rem);
        font-weight: 800;
        margin: 0 auto;
        position: relative;
        display: inline-block;
        padding-bottom: 14px;
    }

    .section-heading::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 64px;
        height: 4px;
        background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold));
        border-radius: 4px;
    }

    .section-subheading {
        max-width: 720px;
        margin: 16px auto 0;
        color: #64748b;
        font-size: 1.02rem;
        line-height: 1.65;
    }

    /* ---------------------------------------------------------
       3. TOP HIGHLIGHTS STRIP
       --------------------------------------------------------- */
    .highlights-strip-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-top: -36px;
        position: relative;
        z-index: 10;
        margin-bottom: 50px;
    }

    .highlight-stat-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 22px 20px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        align-items: center;
        gap: 16px;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .highlight-stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .stat-icon-badge {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .stat-navy { background: rgba(20, 58, 145, 0.08); color: var(--cca-navy); }
    .stat-gold { background: rgba(212, 168, 67, 0.12); color: var(--cca-gold-dark); }
    .stat-blue-alt { background: rgba(7, 9, 90, 0.08); color: #07095a; }
    .stat-red { background: rgba(207, 7, 7, 0.08); color: var(--cca-red); }

    .stat-text-box h4 {
        margin: 0;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
        line-height: 1.2;
    }

    .stat-text-box p {
        margin: 4px 0 0;
        font-size: 0.84rem;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    /* ---------------------------------------------------------
       4. SEARCH & FILTER TOOLBAR
       --------------------------------------------------------- */
    .filter-toolbar-wrapper {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 20px 24px;
        box-shadow: var(--cca-card-shadow);
        margin-bottom: 40px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .search-input-wrap {
        position: relative;
        flex: 1 1 320px;
        max-width: 420px;
    }

    .search-input-wrap input {
        width: 100%;
        padding: 12px 18px 12px 44px;
        border: 1.5px solid var(--cca-border);
        border-radius: 999px;
        font-size: 0.92rem;
        color: #1e293b;
        background: #f8fafc;
        transition: all 0.2s ease;
        outline: none;
    }

    .search-input-wrap input:focus {
        background: #ffffff;
        border-color: var(--cca-navy);
        box-shadow: 0 0 0 4px rgba(20, 58, 145, 0.1);
    }

    .search-input-wrap i.search-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
        width: 18px;
        height: 18px;
    }

    .search-clear-btn {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        display: none;
        padding: 4px;
    }

    .search-clear-btn:hover {
        color: var(--cca-red);
    }

    .filter-pills-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-pill-btn {
        padding: 8px 16px;
        border-radius: 999px;
        border: 1px solid var(--cca-border);
        background: #f8fafc;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .filter-pill-btn:hover {
        background: #e2e8f0;
        color: var(--cca-navy);
    }

    .filter-pill-btn.active {
        background: var(--cca-navy);
        color: #ffffff;
        border-color: var(--cca-navy);
        box-shadow: 0 4px 12px rgba(20, 58, 145, 0.2);
    }

    .filter-count-badge {
        font-size: 0.84rem;
        font-weight: 700;
        color: #64748b;
        margin-left: auto;
    }

    /* ---------------------------------------------------------
       5. FEATURED BULLETIN BANNER
       --------------------------------------------------------- */
    .featured-bulletin-card {
        background: linear-gradient(135deg, #0b2361 0%, #143a91 60%, #1e4bb5 100%);
        border-radius: 22px;
        padding: 36px 40px;
        color: #ffffff;
        margin-bottom: 45px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 16px 36px -10px rgba(20, 58, 145, 0.35);
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 32px;
        align-items: center;
    }

    .featured-bulletin-card::before {
        content: '';
        position: absolute;
        right: -80px;
        bottom: -80px;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.15) 0%, rgba(255, 222, 27, 0) 70%);
        pointer-events: none;
    }

    .featured-tag-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--cca-gold);
        color: var(--cca-navy-dark);
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 12px;
    }

    .featured-bulletin-card h3 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.4rem, 2.2vw, 1.85rem);
        font-weight: 800;
        margin: 0 0 12px;
        line-height: 1.25;
    }

    .featured-bulletin-card p {
        color: #e2e8f0;
        font-size: 0.98rem;
        line-height: 1.6;
        margin: 0 0 20px;
        max-width: 780px;
    }

    .featured-meta-row {
        display: flex;
        align-items: center;
        gap: 18px;
        font-size: 0.85rem;
        color: #cbd5e1;
        font-weight: 600;
    }

    .featured-meta-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .featured-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        color: var(--cca-navy);
        padding: 13px 26px;
        border-radius: 999px;
        font-size: 0.92rem;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
        transition: all 0.25s ease;
        white-space: nowrap;
        border: none;
        cursor: pointer;
    }

    .featured-action-btn:hover {
        background: var(--cca-gold);
        color: var(--cca-navy-dark);
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(255, 222, 27, 0.35);
    }

    /* ---------------------------------------------------------
       6. MAIN ANNOUNCEMENTS GRID & CARDS
       --------------------------------------------------------- */
    .announcements-main-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 36px;
        align-items: start;
    }

    .announcements-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 26px;
    }

    .announcement-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 26px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .announcement-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
    }

    .announcement-card.target-all::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }
    .announcement-card.target-students::before { background: linear-gradient(90deg, var(--cca-navy), #3b82f6); }
    .announcement-card.target-teachers::before { background: linear-gradient(90deg, var(--cca-navy-dark), var(--cca-navy)); }
    .announcement-card.target-parents::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }
    .announcement-card.target-event::before { background: linear-gradient(90deg, var(--cca-red), #cf0707); }

    .announcement-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .card-top-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }

    .card-date-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.82rem;
        color: #64748b;
        font-weight: 600;
    }

    .audience-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .audience-all { background: #fefce8; color: var(--cca-gold-dark); border: 1px solid rgba(212, 168, 67, 0.3); }
    .audience-students { background: #eff6ff; color: var(--cca-navy); border: 1px solid rgba(20, 58, 145, 0.2); }
    .audience-teachers { background: #e0e7ff; color: #07095a; border: 1px solid rgba(7, 9, 90, 0.2); }
    .audience-parents { background: #fef9c3; color: #b45309; border: 1px solid rgba(245, 158, 11, 0.25); }
    .audience-event { background: #fef2f2; color: var(--cca-red); border: 1px solid rgba(224, 19, 13, 0.2); }

    .announcement-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.25rem;
        font-weight: 800;
        line-height: 1.35;
        margin: 0 0 12px;
        transition: color 0.2s ease;
    }

    .announcement-card:hover h3 {
        color: var(--cca-navy);
    }

    .announcement-snippet {
        color: #475569;
        font-size: 0.94rem;
        line-height: 1.65;
        margin-bottom: 20px;
        display: -webkit-box;
        -webkit-line-clamp: 4;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .announcement-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1px solid var(--cca-border);
        padding-top: 16px;
        margin-top: auto;
    }

    .btn-read-modal {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--cca-navy);
        background: transparent;
        border: none;
        font-size: 0.88rem;
        font-weight: 800;
        cursor: pointer;
        padding: 0;
        transition: all 0.2s ease;
    }

    .btn-read-modal:hover {
        color: var(--cca-gold-dark);
        transform: translateX(3px);
    }

    .btn-share-bulletin {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #f1f5f9;
        color: #64748b;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-share-bulletin:hover {
        background: var(--cca-navy);
        color: #ffffff;
    }

    /* ---------------------------------------------------------
       7. SIDEBAR & SUPPLEMENTAL RESOURCES
       --------------------------------------------------------- */
    .announcements-sidebar {
        display: flex;
        flex-direction: column;
        gap: 26px;
    }

    .sidebar-widget-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 24px;
        box-shadow: var(--cca-card-shadow);
    }

    .sidebar-widget-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1.5px solid var(--cca-border);
    }

    .sidebar-widget-header i {
        color: var(--cca-navy);
        width: 20px;
        height: 20px;
    }

    .sidebar-widget-header h4 {
        margin: 0;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.12rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .calendar-quick-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .calendar-quick-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .quick-date-box {
        width: 44px;
        height: 48px;
        border-radius: 10px;
        background: var(--cca-navy);
        color: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        flex-shrink: 0;
    }

    .quick-date-month {
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        line-height: 1;
        color: var(--cca-gold);
    }

    .quick-date-day {
        font-size: 1.15rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .quick-event-info h5 {
        margin: 0 0 2px;
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
    }

    .quick-event-info p {
        margin: 0;
        font-size: 0.8rem;
        color: #64748b;
    }

    .sidebar-resource-links {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .resource-link-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid var(--cca-border);
        color: var(--cca-navy) !important;
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .resource-link-btn span,
    .resource-link-btn i {
        color: inherit !important;
        transition: color 0.2s ease;
    }

    .resource-link-btn:hover {
        background: var(--cca-navy) !important;
        color: #ffffff !important;
        border-color: var(--cca-navy) !important;
        transform: translateX(3px);
    }

    .resource-link-btn:hover span,
    .resource-link-btn:hover i {
        color: #ffffff !important;
    }

    .resource-link-btn span {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .advisory-notice-box {
        background: #fef2f2;
        border: 1px solid rgba(224, 19, 13, 0.25);
        border-radius: 16px;
        padding: 18px;
    }

    .advisory-notice-header {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--cca-red);
        font-weight: 800;
        font-size: 0.92rem;
        margin-bottom: 8px;
    }

    .advisory-notice-box p {
        margin: 0;
        font-size: 0.84rem;
        line-height: 1.55;
        color: #7f1d1d;
    }

    /* ---------------------------------------------------------
       8. EMPTY STATE
       --------------------------------------------------------- */
    .empty-state-card {
        background: #ffffff;
        border: 1.5px dashed var(--cca-border);
        border-radius: 22px;
        padding: 60px 24px;
        text-align: center;
        grid-column: 1 / -1;
    }

    .empty-state-icon {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 18px;
    }

    .empty-state-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.4rem;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .empty-state-card p {
        color: #64748b;
        font-size: 0.95rem;
        max-width: 440px;
        margin: 0 auto 20px;
    }

    /* ---------------------------------------------------------
       9. ANNOUNCEMENT MODAL DIALOG
       --------------------------------------------------------- */
    .bulletin-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(11, 35, 97, 0.65);
        backdrop-filter: blur(6px);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        opacity: 0;
        transition: opacity 0.25s ease;
    }

    .bulletin-modal-backdrop.active {
        display: flex;
        opacity: 1;
    }

    .bulletin-modal-container {
        background: #ffffff;
        border-radius: 24px;
        width: 100%;
        max-width: 680px;
        max-height: 88vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        position: relative;
        transform: scale(0.95) translateY(10px);
        transition: transform 0.25s ease;
        padding: 36px;
    }

    .bulletin-modal-backdrop.active .bulletin-modal-container {
        transform: scale(1) translateY(0);
    }

    .modal-close-btn {
        position: absolute;
        right: 22px;
        top: 22px;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #f1f5f9;
        border: none;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .modal-close-btn:hover {
        background: var(--cca-red);
        color: #ffffff;
    }

    .modal-meta-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .modal-title {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.6rem;
        font-weight: 800;
        line-height: 1.3;
        margin: 0 0 20px;
    }

    .modal-body-content {
        color: #334155;
        font-size: 1rem;
        line-height: 1.75;
        border-top: 1px solid var(--cca-border);
        border-bottom: 1px solid var(--cca-border);
        padding: 20px 0;
        margin-bottom: 24px;
        white-space: pre-wrap;
    }

    .modal-footer-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .modal-author-tag {
        font-size: 0.85rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* ---------------------------------------------------------
       9B. FACEBOOK LIVE FEED SECTION
       --------------------------------------------------------- */
    .facebook-live-section {
        margin-top: 70px;
        padding-top: 60px;
        border-top: 1.5px solid #e2e8f0;
    }

    .fb-section-header {
        text-align: center;
        max-width: 750px;
        margin: 0 auto 40px;
    }

    .fb-live-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eff6ff;
        color: #1877f2;
        border: 1px solid rgba(24, 119, 242, 0.25);
        padding: 6px 16px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 12px;
    }

    .live-pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #1877f2;
        box-shadow: 0 0 0 0 rgba(24, 119, 242, 0.7);
        animation: pulse-blue 2s infinite;
    }

    @keyframes pulse-blue {
        0% {
            box-shadow: 0 0 0 0 rgba(24, 119, 242, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(24, 119, 242, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(24, 119, 242, 0);
        }
    }

    .fb-section-title {
        color: var(--cca-navy-dark, #07095a);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.6rem, 2.5vw, 2.2rem);
        font-weight: 800;
        margin: 0 0 10px;
    }

    .fb-section-subtitle {
        color: #64748b;
        font-size: 0.98rem;
        line-height: 1.6;
        margin: 0;
    }

    .fb-stream-layout {
        display: grid;
        grid-template-columns: minmax(0, 520px) 1fr;
        gap: 36px;
        align-items: start;
    }

    .fb-embed-card {
        background: #ffffff;
        border: 1px solid var(--cca-border, #e2e8f0);
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.06);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .fb-embed-card-header {
        padding: 16px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .fb-header-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .fb-avatar-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #1877f2;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.1rem;
    }

    .fb-header-text strong {
        display: block;
        color: var(--cca-navy-dark, #07095a);
        font-size: 0.92rem;
        line-height: 1.2;
    }

    .fb-header-text span {
        font-size: 0.76rem;
        color: #64748b;
    }

    .fb-live-indicator {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #07095a;
        background: #eff6ff;
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid rgba(7, 9, 90, 0.2);
    }

    .fb-embed-card-body {
        padding: 16px;
        min-height: 600px;
        display: flex;
        justify-content: center;
        background: #ffffff;
    }

    /* Companion side panel */
    .fb-companion-panel {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .fb-info-card {
        background: #ffffff;
        border: 1px solid var(--cca-border, #e2e8f0);
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.05);
    }

    .fb-info-card h4 {
        color: var(--cca-navy-dark, #07095a);
        font-size: 1.25rem;
        font-weight: 800;
        margin: 0 0 8px;
        font-family: 'Outfit', 'Montserrat', sans-serif;
    }

    .fb-info-card p {
        color: #64748b;
        font-size: 0.92rem;
        line-height: 1.6;
        margin: 0 0 20px;
    }

    .fb-highlights-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-bottom: 24px;
    }

    .fb-highlight-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .fb-highlight-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #eff6ff;
        color: #1877f2;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .fb-highlight-text h5 {
        margin: 0 0 3px;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--cca-navy-dark, #07095a);
    }

    .fb-highlight-text p {
        margin: 0;
        font-size: 0.84rem;
        color: #64748b;
        line-height: 1.45;
    }

    .fb-actions-group {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .btn-fb-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #1877f2;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.92rem;
        padding: 12px 24px;
        border-radius: 12px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(24, 119, 242, 0.3);
        transition: all 0.2s ease;
    }

    .btn-fb-primary:hover {
        background: #166fe5;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(24, 119, 242, 0.4);
        color: #ffffff;
    }

    .btn-fb-messenger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        color: var(--cca-navy-dark, #07095a);
        font-weight: 700;
        font-size: 0.92rem;
        padding: 12px 22px;
        border-radius: 12px;
        text-decoration: none;
        border: 1px solid #cbd5e1;
        transition: all 0.2s ease;
    }

    .btn-fb-messenger:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
        color: var(--cca-navy-dark, #07095a);
    }

    @media (max-width: 1024px) {
        .fb-stream-layout {
            grid-template-columns: 1fr;
        }
        .fb-embed-card {
            max-width: 520px;
            margin: 0 auto;
            width: 100%;
        }
    }

    /* ---------------------------------------------------------
       10. CALL TO ACTION BANNER
       --------------------------------------------------------- */
    .announcements-cta-section {
        background: linear-gradient(135deg, var(--cca-navy-dark) 0%, var(--cca-navy) 100%);
        padding: 75px 0;
        position: relative;
        overflow: hidden;
        color: #ffffff;
    }

    .announcements-cta-section::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            radial-gradient(circle at 10% 20%, rgba(255, 222, 27, 0.12) 0%, transparent 40%),
            radial-gradient(circle at 90% 80%, rgba(224, 19, 13, 0.12) 0%, transparent 40%);
        pointer-events: none;
    }

    .announcements-cta-content {
        position: relative;
        z-index: 2;
        text-align: center;
        max-width: 780px;
        margin: 0 auto;
    }

    .announcements-cta-content h2 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.85rem, 3.2vw, 2.6rem);
        font-weight: 800;
        margin: 0 0 16px;
    }

    .announcements-cta-content p {
        color: #e2e8f0;
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 0 32px;
    }

    .announcements-cta-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .cta-btn-gold {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--cca-gold);
        color: var(--cca-navy-dark);
        font-weight: 800;
        font-size: 0.95rem;
        padding: 14px 28px;
        border-radius: 999px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(255, 222, 27, 0.4);
        transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .cta-btn-gold:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(255, 222, 27, 0.6);
        background: #ffe347;
    }

    .cta-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.3);
        font-weight: 700;
        font-size: 0.95rem;
        padding: 14px 28px;
        border-radius: 999px;
        text-decoration: none;
        backdrop-filter: blur(8px);
        transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease;
    }

    .cta-btn-outline:hover {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.2);
        border-color: #ffffff;
    }

    /* ---------------------------------------------------------
       11. RESPONSIVE BREAKPOINTS
       --------------------------------------------------------- */
    @media (max-width: 1024px) {
        .highlights-strip-grid {
            grid-template-columns: repeat(2, 1fr);
            margin-top: 20px;
        }

        .announcements-main-layout {
            grid-template-columns: 1fr;
        }

        .featured-bulletin-card {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .page-hero {
            min-height: auto;
            padding-top: 80px;
        }

        .hero-collage {
            left: 0;
            opacity: 0.25;
        }

        .hero-wave {
            left: 0;
            opacity: 1;
        }

        .hero-content-page {
            padding: 40px 16px 50px;
        }

        .announcements-grid {
            grid-template-columns: 1fr;
        }

        .filter-toolbar-wrapper {
            flex-direction: column;
            align-items: stretch;
        }

        .search-input-wrap {
            max-width: 100%;
        }

        .bulletin-modal-container {
            padding: 24px 20px;
        }
    }

    @media (max-width: 480px) {
        .page-hero {
            min-height: auto;
            padding-top: calc(var(--navbar-height, 68px) + 14px);
            padding-bottom: 50px;
        }

        .hero-content-page {
            padding: 20px 16px 50px;
        }

        .hero-content-page h1 {
            font-size: clamp(2rem, 7.5vw, 2.5rem);
            line-height: 1.15;
        }

        .hero-badge-outer {
            margin-bottom: 16px;
        }

        .hero-badge-pill {
            font-size: 0.74rem;
            padding: 5px 14px;
            gap: 6px;
        }

        .hero-wave-yellow { height: 75px !important; }
        .hero-wave-red { height: 58px !important; }
        .hero-wave-blue { height: 42px !important; }

        .highlights-strip-grid {
            grid-template-columns: 1fr;
        }

        .filter-pills-group {
            overflow-x: auto;
            padding-bottom: 4px;
        }
    }
</style>

<div class="announcements-page-wrapper">
    {{-- =========================================================
       HERO SECTION
       ========================================================= --}}
    <section class="page-hero">
        <div class="hero-collage"></div>
        <div class="hero-wave hero-wave-yellow"></div>
        <div class="hero-wave hero-wave-red"></div>
        <div class="hero-wave hero-wave-blue"></div>

        <div class="container">
            <div class="hero-content-page">
                <div class="breadcrumb">
                    <a href="{{ route('home') }}">Home</a>
                    <span class="separator">/</span>
                    <span class="current">Announcements</span>
                </div>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span data-cms-key="announcements.hero_badge">{{ $cms['announcements.hero_badge'] ?? 'Campus Bulletins & Updates' }}</span>
                        </div>
                    </div>
                </div>
                <h1 data-cms-key="announcements.hero_title">{{ $cms['announcements.hero_title'] ?? 'Announcements & Events' }}</h1>
                <div class="hero-tagline-quote" data-cms-key="announcements.hero_tagline">
                    &ldquo;{{ $cms['announcements.hero_tagline'] ?? 'Stay informed with timely notices, academic circulars, and school community events.' }}&rdquo;
                </div>
                <p data-cms-key="announcements.hero_desc">
                    {{ $cms['announcements.hero_desc'] ?? 'Welcome to the official announcements portal of Christ Centered Academy of Lipa City Inc. Access official circulars, event schedules, DepEd advisories, and campus bulletins.' }}
                </p>
                <div class="hero-action-group">
                    <a href="#bulletins" class="hero-scroll-btn">
                        <i data-lucide="newspaper" style="width: 16px; height: 16px;"></i>
                        <span>Browse Bulletins</span>
                    </a>
                    <a href="{{ route('calendar') }}" class="hero-secondary-btn">
                        <i data-lucide="calendar" style="width: 16px; height: 16px;"></i>
                        <span>School Calendar</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       MAIN ANNOUNCEMENTS SECTION
       ========================================================= --}}
    <section class="section-spacing-alt" id="bulletins">
        <div class="container">
            {{-- Quick Highlights Strip --}}
            <div class="highlights-strip-grid">
                <div class="highlight-stat-card">
                    <div class="stat-icon-badge stat-navy">
                        <i data-lucide="bell" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div class="stat-text-box">
                        <h4>{{ isset($announcements) ? $announcements->total() : '0' }}</h4>
                        <p>Published Notices</p>
                    </div>
                </div>

                @php
                    $activeSyModel = $activeSchoolYear ?? \App\Models\SchoolYear::where('is_current', true)->first() ?? \App\Models\SchoolYear::orderByDesc('start_date')->first();
                    $activeSyRaw = $activeSyModel?->name ?? (now()->month >= 6 ? now()->year . '–' . (now()->year + 1) : (now()->year - 1) . '–' . now()->year);
                    $cleanSy = trim(str_ireplace('S.Y.', '', $activeSyRaw));
                    $displaySy = 'S.Y. ' . str_replace('-', '–', $cleanSy);
                @endphp
                <div class="highlight-stat-card">
                    <div class="stat-icon-badge stat-gold">
                        <i data-lucide="calendar-check" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div class="stat-text-box">
                        <h4>{{ $displaySy }}</h4>
                        <p>Academic Year</p>
                    </div>
                </div>

                <div class="highlight-stat-card">
                    <div class="stat-icon-badge stat-emerald">
                        <i data-lucide="check-circle-2" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div class="stat-text-box">
                        <h4>Open</h4>
                        <p>Office Inquiries</p>
                    </div>
                </div>

                <div class="highlight-stat-card">
                    <div class="stat-icon-badge stat-red">
                        <i data-lucide="shield-alert" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div class="stat-text-box">
                        <h4>DepEd Aligned</h4>
                        <p>Official Bulletins</p>
                    </div>
                </div>
            </div>

            {{-- Section Title --}}
            <div class="section-title-wrap">
                <span class="section-eyebrow">Official Communications</span>
                <h2 class="section-heading">Campus News &amp; Bulletins</h2>
                <p class="section-subheading">
                    Explore circulars for students, parents, and faculty. Filter by audience or search directly for specific keywords.
                </p>
            </div>

            {{-- Featured Bulletin Card (Latest item if present) --}}
            @if(isset($announcements) && $announcements->count() > 0)
                @php $featured = $announcements->first(); @endphp
                <div class="featured-bulletin-card">
                    <div>
                        <div class="featured-tag-pill">
                            <i data-lucide="megaphone" style="width: 13px; height: 13px;"></i>
                            <span>Latest Announcement</span>
                        </div>
                        <h3>{{ $featured->title }}</h3>
                        <p>{{ Str::limit($featured->content, 180) }}</p>
                        <div class="featured-meta-row">
                            <div class="featured-meta-item">
                                <i data-lucide="calendar" style="width: 15px; height: 15px;"></i>
                                <span>{{ $featured->published_at ? $featured->published_at->format('F d, Y') : 'Recent' }}</span>
                            </div>
                            <div class="featured-meta-item">
                                <i data-lucide="users" style="width: 15px; height: 15px;"></i>
                                <span>Audience: {{ ucfirst($featured->target_audience ?? 'School-Wide') }}</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <button type="button" class="featured-action-btn" onclick="openAnnouncementModal({{ json_encode($featured->title) }}, {{ json_encode($featured->content) }}, '{{ $featured->published_at ? $featured->published_at->format('M d, Y') : '' }}', '{{ ucfirst($featured->target_audience ?? 'All') }}')">
                            <span>Read Full Notice</span>
                            <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>
            @endif

            {{-- Search & Filter Toolbar --}}
            <div class="filter-toolbar-wrapper" id="search-filter">
                <div class="search-input-wrap">
                    <i data-lucide="search" class="search-icon"></i>
                    <input type="text" id="announcement-search" placeholder="Search notices by title or content..." oninput="handleSearch(this.value)">
                    <button type="button" class="search-clear-btn" id="search-clear-btn" onclick="clearSearch()">
                        <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>

                <div class="filter-pills-group">
                    <button type="button" class="filter-pill-btn active" data-filter="all" onclick="filterAnnouncements('all', this)">
                        <i data-lucide="layers" style="width: 14px; height: 14px;"></i>
                        <span>All</span>
                    </button>
                    <button type="button" class="filter-pill-btn" data-filter="students" onclick="filterAnnouncements('students', this)">
                        <i data-lucide="graduation-cap" style="width: 14px; height: 14px;"></i>
                        <span>Students</span>
                    </button>
                    <button type="button" class="filter-pill-btn" data-filter="parents" onclick="filterAnnouncements('parents', this)">
                        <i data-lucide="home" style="width: 14px; height: 14px;"></i>
                        <span>Parents</span>
                    </button>
                    <button type="button" class="filter-pill-btn" data-filter="teachers" onclick="filterAnnouncements('teachers', this)">
                        <i data-lucide="briefcase" style="width: 14px; height: 14px;"></i>
                        <span>Faculty</span>
                    </button>
                    <button type="button" class="filter-pill-btn" data-filter="events" onclick="filterAnnouncements('events', this)">
                        <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                        <span>Upcoming Events</span>
                    </button>
                </div>

                <div class="filter-count-badge" id="results-count-badge">
                    Showing {{ isset($announcements) ? $announcements->count() : 0 }} bulletins
                </div>
            </div>

            {{-- Main Layout: Cards Grid + Sidebar --}}
            <div class="announcements-main-layout">
                {{-- Left: Grid of Announcement Cards --}}
                <div class="announcements-grid" id="announcements-grid-container">
                    @if(isset($announcements) && $announcements->count() > 0)
                        @foreach($announcements as $announcement)
                            @php
                                $aud = strtolower($announcement->target_audience ?? 'all');
                                $isEvent = $announcement->published_at && $announcement->published_at->isFuture();
                                $filterCategory = $isEvent ? 'events' : ($aud === 'all' ? 'all' : $aud);
                            @endphp

                            <div class="announcement-card target-{{ $isEvent ? 'event' : $aud }}" data-category="{{ $filterCategory }}" data-title="{{ strtolower($announcement->title) }}" data-content="{{ strtolower($announcement->content) }}">
                                <div>
                                    <div class="card-top-meta">
                                        <div class="card-date-badge">
                                            <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                                            <time>{{ $announcement->published_at ? $announcement->published_at->format('M d, Y') : 'Recent' }}</time>
                                        </div>

                                        @if($isEvent)
                                            <span class="audience-pill audience-event">
                                                <i data-lucide="clock" style="width: 11px; height: 11px;"></i> Upcoming
                                            </span>
                                        @elseif($aud === 'students')
                                            <span class="audience-pill audience-students">
                                                <i data-lucide="graduation-cap" style="width: 11px; height: 11px;"></i> Students
                                            </span>
                                        @elseif($aud === 'teachers')
                                            <span class="audience-pill audience-teachers">
                                                <i data-lucide="briefcase" style="width: 11px; height: 11px;"></i> Faculty
                                            </span>
                                        @elseif($aud === 'parents')
                                            <span class="audience-pill audience-parents">
                                                <i data-lucide="home" style="width: 11px; height: 11px;"></i> Parents
                                            </span>
                                        @else
                                            <span class="audience-pill audience-all">
                                                <i data-lucide="globe" style="width: 11px; height: 11px;"></i> School-Wide
                                            </span>
                                        @endif
                                    </div>

                                    <h3>{{ $announcement->title }}</h3>

                                    <div class="announcement-snippet">
                                        {!! nl2br(e($announcement->content)) !!}
                                    </div>
                                </div>

                                <div class="announcement-card-footer">
                                    <button type="button" class="btn-read-modal" onclick="openAnnouncementModal({{ json_encode($announcement->title) }}, {{ json_encode($announcement->content) }}, '{{ $announcement->published_at ? $announcement->published_at->format('M d, Y') : '' }}', '{{ ucfirst($announcement->target_audience ?? 'School-Wide') }}')">
                                        <span>Read Full Bulletin</span>
                                        <i data-lucide="chevron-right" style="width: 15px; height: 15px;"></i>
                                    </button>

                                    <button type="button" class="btn-share-bulletin" title="Share Announcement Link" onclick="copyAnnouncementLink({{ json_encode($announcement->title) }})">
                                        <i data-lucide="share-2" style="width: 15px; height: 15px;"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="empty-state-card">
                            <div class="empty-state-icon">
                                <i data-lucide="megaphone" style="width: 32px; height: 32px;"></i>
                            </div>
                            <h3>No Announcements Yet</h3>
                            <p>We are currently updating our campus bulletins. Check back soon or visit our Facebook page for recent updates.</p>
                            <a href="{{ route('home') }}" class="hero-scroll-btn" style="margin-top: 10px;">
                                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                                <span>Return to Home</span>
                            </a>
                        </div>
                    @endif

                    {{-- Search No Match Fallback (Hidden by default) --}}
                    <div class="empty-state-card" id="search-empty-state" style="display: none;">
                        <div class="empty-state-icon">
                            <i data-lucide="search-x" style="width: 32px; height: 32px;"></i>
                        </div>
                        <h3>No Matching Bulletins Found</h3>
                        <p>We couldn't find any announcements matching your search query. Try searching for different keywords or resetting filters.</p>
                        <button type="button" class="hero-scroll-btn" onclick="clearSearch()" style="margin-top: 10px;">
                            <span>Reset Filters</span>
                        </button>
                    </div>
                </div>

                {{-- Right: Sidebar Resources --}}
                <div class="announcements-sidebar">
                    {{-- Calendar Quick Widget --}}
                    <div class="sidebar-widget-card">
                        <div class="sidebar-widget-header">
                            <i data-lucide="calendar"></i>
                            <h4>Upcoming Dates</h4>
                        </div>
                        <div class="calendar-quick-list">
                            <div class="calendar-quick-item">
                                <div class="quick-date-box">
                                    <span class="quick-date-month">DepEd</span>
                                    <span class="quick-date-day">Q1</span>
                                </div>
                                <div class="quick-event-info">
                                    <h5>Quarterly Examinations</h5>
                                    <p>First Grading Period Assessments</p>
                                </div>
                            </div>

                            <div class="calendar-quick-item">
                                <div class="quick-date-box" style="background: var(--cca-gold-dark);">
                                    <span class="quick-date-month" style="color: #ffffff;">CCA</span>
                                    <span class="quick-date-day">Oct</span>
                                </div>
                                <div class="quick-event-info">
                                    <h5>School Foundation Week</h5>
                                    <p>Spiritual Emphasis &amp; Fellowship</p>
                                </div>
                            </div>

                            <div class="calendar-quick-item">
                                <div class="quick-date-box" style="background: var(--cca-red);">
                                    <span class="quick-date-month" style="color: #ffffff;">Dec</span>
                                    <span class="quick-date-day">20</span>
                                </div>
                                <div class="quick-event-info">
                                    <h5>Christmas Break Begins</h5>
                                    <p>DepEd Official Holiday Recess</p>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 18px; text-align: center;">
                            <a href="{{ route('calendar') }}" class="resource-link-btn" style="justify-content: center; background: #ffffff;">
                                <span>View Full School Calendar</span>
                                <i data-lucide="arrow-right" style="width: 15px; height: 15px;"></i>
                            </a>
                        </div>
                    </div>

                    {{-- School Circulars & Quick Downloads --}}
                    <div class="sidebar-widget-card">
                        <div class="sidebar-widget-header">
                            <i data-lucide="file-text"></i>
                            <h4>School Documents</h4>
                        </div>
                        <div class="sidebar-resource-links">
                            <a href="{{ route('handbook') }}" class="resource-link-btn">
                                <span><i data-lucide="book-open" style="width: 16px; height: 16px;"></i> Student Handbook</span>
                                <i data-lucide="chevron-right" style="width: 15px; height: 15px;"></i>
                            </a>
                            <a href="{{ route('admissions') }}" class="resource-link-btn">
                                <span><i data-lucide="clipboard-check" style="width: 16px; height: 16px;"></i> Admission Guide</span>
                                <i data-lucide="chevron-right" style="width: 15px; height: 15px;"></i>
                            </a>
                            <a href="{{ route('programs') }}" class="resource-link-btn">
                                <span><i data-lucide="award" style="width: 16px; height: 16px;"></i> Academic Programs</span>
                                <i data-lucide="chevron-right" style="width: 15px; height: 15px;"></i>
                            </a>
                            <a href="{{ route('contact') }}" class="resource-link-btn">
                                <span><i data-lucide="phone" style="width: 16px; height: 16px;"></i> Inquiries &amp; Directory</span>
                                <i data-lucide="chevron-right" style="width: 15px; height: 15px;"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Emergency / Weather Advisory Protocol --}}
                    <div class="advisory-notice-box">
                        <div class="advisory-notice-header">
                            <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
                            <span>Class Suspension Protocol</span>
                        </div>
                        <p>
                            In case of inclement weather or local declarations by DepEd Lipa City / Lipa LGU, automatic suspension guidelines will be observed. Follow our official Facebook channel for live alerts.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Pagination --}}
            @if(isset($announcements) && $announcements->hasPages())
                <div style="margin-top: 50px; display: flex; justify-content: center;">
                    {{ $announcements->links() }}
                </div>
            @endif

            {{-- =========================================================
               OFFICIAL FACEBOOK LIVE FEED & SOCIAL STREAM
               ========================================================= --}}
            <div class="facebook-live-section" id="facebook-live-feed">
                <div class="fb-section-header">
                    <div class="fb-live-badge">
                        <span class="live-pulse-dot"></span>
                        <span>Official Social Channel</span>
                    </div>
                    <h2 class="fb-section-title">Live Facebook Campus Bulletins</h2>
                    <p class="fb-section-subtitle">
                        Stay connected with real-time advisories, photo galleries, student recognitions, and event livestreams synced straight from Christ-Centered Academy's official page.
                    </p>
                </div>

                <div class="fb-stream-layout">
                    {{-- Left Column: Live Embed Card --}}
                    <div class="fb-embed-card">
                        <div class="fb-embed-card-header">
                            <div class="fb-header-info">
                                <div class="fb-avatar-circle">
                                    <svg style="width: 20px; height: 20px; fill: #ffffff;" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                </div>
                                <div class="fb-header-text">
                                    <strong>Christ-Centered Academy - Lipa</strong>
                                    <span>@christcenteredacademyoflipa &bull; Official Page</span>
                                </div>
                            </div>
                            <span class="fb-live-indicator">
                                <i data-lucide="activity" style="width: 12px; height: 12px;"></i>
                                <span>Live Stream</span>
                            </span>
                        </div>

                        <div class="fb-embed-card-body">
                            {{-- ═══════════════════════════════════════════════════════════
                                 FACEBOOK PAGE PLUGIN — DIRECT IFRAME EMBED
                                 Root cause of blank timeline: XFBML div.fb-page silently
                                 drops post content when the site domain is not registered
                                 in a Facebook App whitelist (App ID required for XFBML).

                                 Fix: Use Facebook's plugins/page.php iframe URL directly.
                                 The iframe is fully self-contained — Facebook handles all
                                 auth internally. No SDK, no App ID, no domain whitelist,
                                 no XFBML parse race conditions.

                                 CSP: frame-src already allows https://www.facebook.com ✅
                                 ═══════════════════════════════════════════════════════════ --}}
                            @php
                                $fbUrl     = !empty($cms['general.facebook_url']) && $cms['general.facebook_url'] !== '#'
                                             ? $cms['general.facebook_url']
                                             : 'https://www.facebook.com/christcenteredacademyoflipa';
                                $fbEncoded = urlencode($fbUrl);
                            @endphp
                            <div class="cca-fb-iframe-wrap" id="cca-fb-page-plugin" style="min-height: 650px; width: 100%; display: flex; justify-content: center;">
                                <iframe
                                    id="cca-fb-page-iframe"
                                    src="https://www.facebook.com/plugins/page.php?href={{ $fbEncoded }}&tabs=timeline%2Cvideos&width=500&height=650&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true&appId="
                                    width="500"
                                    height="650"
                                    style="border:none;overflow:hidden;display:block;width:100%;max-width:500px;"
                                    scrolling="no"
                                    frameborder="0"
                                    allowtransparency="true"
                                    allowfullscreen="true"
                                    allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                                    loading="lazy"
                                    title="Christ-Centered Academy Official Facebook Page"
                                    aria-label="Christ-Centered Academy Facebook Page feed"
                                ></iframe>
                                {{-- Graceful no-JS / blocked fallback --}}
                                <noscript>
                                    <p style="padding:16px;color:#475569;font-size:0.9rem;">
                                        <a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer" style="color:#1877f2;font-weight:700;">
                                            View Christ-Centered Academy on Facebook &rarr;
                                        </a>
                                    </p>
                                </noscript>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: Campus Social Highlights & Quick Messenger --}}
                    <div class="fb-companion-panel">
                        <div class="fb-info-card">
                            <h4>Why Follow Our Facebook Community?</h4>
                            <p>
                                Get immediate notifications on mobile and connect directly with the Christ-Centered Academy school community.
                            </p>

                            <div class="fb-highlights-list">
                                <div class="fb-highlight-item">
                                    <div class="fb-highlight-icon" style="background: #fef2f2; color: #dc2626;">
                                        <i data-lucide="alert-triangle" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div class="fb-highlight-text">
                                        <h5>Urgent Weather &amp; Suspension Bulletins</h5>
                                        <p>Real-time class suspension declarations from DepEd Lipa and Lipa City CDRRMO during typhoons or emergencies.</p>
                                    </div>
                                </div>

                                <div class="fb-highlight-item">
                                    <div class="fb-highlight-icon" style="background: #eff6ff; color: #1d4ed8;">
                                        <i data-lucide="camera" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div class="fb-highlight-text">
                                        <h5>High-Res Campus Photo Galleries</h5>
                                        <p>Full photo coverage from Foundation Week, Intramurals, Science Fairs, and Moving Up Recognition exercises.</p>
                                    </div>
                                </div>

                                <div class="fb-highlight-item">
                                    <div class="fb-highlight-icon" style="background: #fefce8; color: #ca8a04;">
                                        <i data-lucide="video" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div class="fb-highlight-text">
                                        <h5>Official Facebook Live Broadcasts</h5>
                                        <p>Stream live school ceremonies, graduation rites, chapel assemblies, and special celebrations from anywhere.</p>
                                    </div>
                                </div>

                                <div class="fb-highlight-item">
                                    <div class="fb-highlight-icon" style="background: #eff6ff; color: #143a91;">
                                        <i data-lucide="message-circle" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div class="fb-highlight-text">
                                        <h5>Direct Messenger Desk</h5>
                                        <p>Inquire directly about enrollment requirements, tuition schedules, and document claim status with our staff.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="fb-actions-group">
                                <a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer" class="btn-fb-primary">
                                    <svg style="width: 16px; height: 16px; fill: currentColor;" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                    <span>Follow on Facebook</span>
                                </a>

                                <a href="https://m.me/christcenteredacademyoflipa" target="_blank" rel="noopener noreferrer" class="btn-fb-messenger">
                                    <i data-lucide="send" style="width: 16px; height: 16px; color: #1877f2;"></i>
                                    <span>Chat via Messenger</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
</section>

    {{-- =========================================================
       ANNOUNCEMENT DETAIL MODAL DIALOG
       ========================================================= --}}
    <div class="bulletin-modal-backdrop" id="announcement-modal" onclick="handleBackdropClick(event)">
        <div class="bulletin-modal-container" role="dialog" aria-modal="true" aria-labelledby="modal-title-elem">
            <button type="button" class="modal-close-btn" onclick="closeAnnouncementModal()" aria-label="Close modal">
                <i data-lucide="x" style="width: 20px; height: 20px;"></i>
            </button>

            <div class="modal-meta-bar">
                <span class="card-date-badge" id="modal-date-elem">
                    <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                    <span>Published Date</span>
                </span>
                <span class="audience-pill audience-all" id="modal-audience-elem">School-Wide</span>
            </div>

            <h2 class="modal-title" id="modal-title-elem">Bulletin Title</h2>

            <div class="modal-body-content" id="modal-body-elem">
                Bulletin content details...
            </div>

            <div class="modal-footer-actions">
                <div class="modal-author-tag">
                    <i data-lucide="building" style="width: 16px; height: 16px; color: var(--cca-navy);"></i>
                    <span>Christ Centered Academy of Lipa City Inc.</span>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="button" class="hero-secondary-btn" onclick="window.print()" style="padding: 8px 18px; font-size: 0.85rem;">
                        <i data-lucide="printer" style="width: 14px; height: 14px;"></i>
                        <span>Print</span>
                    </button>
                    <button type="button" class="hero-scroll-btn" onclick="closeAnnouncementModal()" style="padding: 8px 20px; font-size: 0.85rem;">
                        <span>Close</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================
       CALL TO ACTION BANNER
       ========================================================= --}}
    <section class="announcements-cta-section" id="announcements-cta">
        <div class="container">
            <div class="announcements-cta-content">
                <h2 data-cms-key="announcements.cta_title">{{ $cms['announcements.cta_title'] ?? 'Have Inquiries About Announcements or Enrollment?' }}</h2>
                <p data-cms-key="announcements.cta_desc">
                    {{ $cms['announcements.cta_desc'] ?? 'Our administrative and admissions offices are ready to assist you. Contact us directly or schedule a visit to our Lipa City campus.' }}
                </p>
                <div class="announcements-cta-actions">
                    <a href="{{ route('contact') }}" class="cta-btn-gold">
                        <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                        <span>Contact Our Office</span>
                    </a>
                    <a href="{{ route('admissions') }}" class="cta-btn-outline">
                        <i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i>
                        <span>Explore Admissions</span>
                    </a>
                    <a href="{{ route('calendar') }}" class="cta-btn-outline">
                        <i data-lucide="calendar" style="width: 18px; height: 18px;"></i>
                        <span>School Calendar</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Faith Band -->
    <section class="faith-band-modern">
        <div class="faith-divider-line"></div>
        <h3 class="faith-band-title">
            {{ $cms['general.hero_badge'] ?? $cms['home.hero_badge'] ?? 'Faith • Excellence • Love' }}
        </h3>
        <div class="faith-divider-line"></div>
    </section>
</div>

<!-- Optional Section Explore Dock -->
@include('partials.explore-dock', [
    'sections' => [
        ['id' => 'bulletins', 'label' => 'Latest Bulletins', 'icon' => 'newspaper', 'color' => 'icon-navy'],
        ['id' => 'search-filter', 'label' => 'Search & Filter', 'icon' => 'search', 'color' => 'icon-red'],
        ['id' => 'announcements-cta', 'label' => 'Admissions & Inquiries', 'icon' => 'mail', 'color' => 'icon-yellow'],
    ]
])

{{-- Facebook SDK loader removed — replaced by direct iframe embed (no SDK required) --}}


{{-- Interactive Scripts --}}
<script>
    let activeFilter = 'all';
    let searchQuery = '';

    function handleSearch(val) {
        searchQuery = (val || '').trim().toLowerCase();
        const clearBtn = document.getElementById('search-clear-btn');
        if (clearBtn) {
            clearBtn.style.display = searchQuery ? 'block' : 'none';
        }
        applyFilters();
    }

    function clearSearch() {
        const input = document.getElementById('announcement-search');
        if (input) input.value = '';
        searchQuery = '';
        const clearBtn = document.getElementById('search-clear-btn');
        if (clearBtn) clearBtn.style.display = 'none';
        applyFilters();
    }

    function filterAnnouncements(category, btn) {
        activeFilter = category;
        document.querySelectorAll('.filter-pill-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        applyFilters();
    }

    function applyFilters() {
        const cards = document.querySelectorAll('.announcements-grid .announcement-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category') || 'all';
            const cardTitle = card.getAttribute('data-title') || '';
            const cardContent = card.getAttribute('data-content') || '';

            const matchesCategory = (activeFilter === 'all') || (cardCat === activeFilter) || (activeFilter === 'events' && cardCat === 'events');
            const matchesSearch = !searchQuery || cardTitle.includes(searchQuery) || cardContent.includes(searchQuery);

            if (matchesCategory && matchesSearch) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const emptyState = document.getElementById('search-empty-state');
        if (emptyState) {
            emptyState.style.display = (visibleCount === 0 && cards.length > 0) ? 'block' : 'none';
        }

        const badge = document.getElementById('results-count-badge');
        if (badge) {
            badge.textContent = `Showing ${visibleCount} bulletin${visibleCount === 1 ? '' : 's'}`;
        }
    }

    function openAnnouncementModal(title, content, date, audience, image) {
        const modal = document.getElementById('announcement-modal');
        if (!modal) return;

        document.getElementById('modal-title-elem').textContent = title;
        document.getElementById('modal-body-elem').textContent = content;
        
        const dateElem = document.getElementById('modal-date-elem');
        if (dateElem) {
            dateElem.innerHTML = `<i data-lucide="calendar" style="width: 14px; height: 14px;"></i> <span>${date || 'Recent'}</span>`;
        }

        const audElem = document.getElementById('modal-audience-elem');
        if (audElem) {
            audElem.textContent = audience || 'School-Wide';
        }

        const imgWrap = document.getElementById('modal-image-wrap');
        const imgElem = document.getElementById('modal-image-elem');
        if (imgWrap && imgElem) {
            if (image) {
                imgElem.src = image;
                imgWrap.style.display = 'block';
            } else {
                imgWrap.style.display = 'none';
                imgElem.src = '';
            }
        }

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (window.lucide) lucide.createIcons();
    }

    function closeAnnouncementModal() {
        const modal = document.getElementById('announcement-modal');
        if (!modal) return;
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    function handleBackdropClick(e) {
        if (e.target.id === 'announcement-modal') {
            closeAnnouncementModal();
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAnnouncementModal();
        }
    });

    function copyAnnouncementLink(title) {
        const url = window.location.href;
        navigator.clipboard.writeText(url).then(() => {
            alert(`Link copied for "${title}"! You can now share this bulletin.`);
        }).catch(() => {
            alert(`Announcement link: ${url}`);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
@endsection
