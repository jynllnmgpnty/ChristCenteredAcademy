@extends('layouts.app')

@section('title', 'Contact Us & Campus Location | Christ Centered Academy of Lipa City, Inc.')
@section('meta_description', 'Get in touch with Christ Centered Academy of Lipa City Inc. (CCALCI). Contact our admissions office, registrar, finance desk, or schedule a campus visit in Inosluban, Lipa City, Batangas.')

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
            'name' => 'Contact Us',
            'item' => route('contact'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
<style>
    /* Leaflet & Map Container Layout */
    .map-embed-container {
        position: relative;
        overflow: hidden;
        min-height: 500px;
        height: 500px;
        border-radius: 20px;
        box-shadow: 0 14px 35px rgba(7, 9, 90, 0.09);
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
    }
    #cca-campus-map {
        width: 100% !important;
        height: 500px !important;
        min-height: 500px !important;
        display: block !important;
        border-radius: 18px;
        position: absolute;
        inset: 0;
        z-index: 2;
        background: transparent;
    }
    #cca-map-loading-view {
        position: absolute;
        inset: 0;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        min-height: 500px;
        padding: 32px;
        text-align: center;
        background: radial-gradient(circle at 50% 50%, #ffffff 0%, #f1f5f9 100%);
    }

    /* Quick Map Toolbar */
    .map-quick-toolbar {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        padding: 5px;
        border-radius: 10px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.12);
    }
    .map-tool-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 11px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #475569;
        background: transparent;
        border: none;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.18s ease;
        text-decoration: none;
    }
    .map-tool-btn:hover {
        background: #f1f5f9;
        color: #07095a;
    }
    .map-tool-btn.active {
        background: #07095a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.2);
    }
    .map-tool-btn.active .btn-accent {
        color: #f4d03f;
    }

    /* Custom CCA Pin Marker */
    .cca-custom-map-icon {
        background: transparent !important;
        border: none !important;
    }
    .cca-marker-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 56px;
    }
    .cca-marker-pulse {
        position: absolute;
        bottom: 2px;
        left: 50%;
        transform: translateX(-50%);
        width: 32px;
        height: 12px;
        background: rgba(220, 38, 38, 0.35);
        border-radius: 50%;
        animation: ccaMarkerShadowPulse 2s ease-in-out infinite;
    }
    .cca-marker-svg {
        position: relative;
        z-index: 2;
        filter: drop-shadow(0 6px 12px rgba(7, 9, 90, 0.35));
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        cursor: pointer;
    }
    .cca-marker-wrapper:hover .cca-marker-svg {
        transform: translateY(-6px) scale(1.08);
    }
    @keyframes ccaMarkerShadowPulse {
        0%, 100% { transform: translateX(-50%) scale(0.85); opacity: 0.5; }
        50% { transform: translateX(-50%) scale(1.4); opacity: 0.15; }
    }
    @keyframes ccaMapSpinPulse {
        0% { transform: scale(0.8); opacity: 0.8; }
        50% { transform: scale(1.3); opacity: 0.2; }
        100% { transform: scale(1.6); opacity: 0; }
    }

    /* Popup Styling */
    .cca-map-popup .leaflet-popup-content-wrapper {
        border-radius: 14px;
        box-shadow: 0 16px 36px rgba(7, 9, 90, 0.18), 0 3px 10px rgba(0,0,0,0.06);
        border: 1.5px solid #e2e8f0;
        padding: 4px;
    }
    .cca-map-popup .leaflet-popup-tip {
        background: #ffffff;
    }
    .leaflet-control-zoom a {
        border-radius: 8px !important;
        color: #07095a !important;
        font-weight: 800 !important;
    }
</style>
@endpush

@section('content')
<style>
    /* =========================================================
       CONTACT US — CCA OFFICIAL BRAND DESIGN SYSTEM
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

    .contact-page-wrapper {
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
        text-transform: none;
    }

    .hero-tagline-quote {
        display: inline-block;
        color: #cf0707;
        font-family: 'Outfit', sans-serif;
        font-style: normal;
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
        color: #07095a;
        border: 2px solid #07095a;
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
        background: #07095a;
        color: #ffde1b;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.25);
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
       3. TOP CHANNELS 4-CARD GRID
       --------------------------------------------------------- */
    .channels-strip-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-top: -36px;
        position: relative;
        z-index: 10;
        margin-bottom: 55px;
    }

    .channel-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 24px 20px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        position: relative;
        overflow: hidden;
    }

    .channel-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }

    .channel-card.chan-location::before { background: linear-gradient(90deg, var(--cca-navy), #3b82f6); }
    .channel-card.chan-phone::before { background: linear-gradient(90deg, var(--cca-navy-dark), var(--cca-navy)); }
    .channel-card.chan-email::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }
    .channel-card.chan-hours::before { background: linear-gradient(90deg, var(--cca-red), #cf0707); }

    .channel-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .channel-icon-badge {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .chan-location .channel-icon-badge { background: #eff6ff; color: var(--cca-navy); }
    .chan-phone .channel-icon-badge { background: #eff6ff; color: var(--cca-navy); }
    .chan-email .channel-icon-badge { background: #fefce8; color: var(--cca-gold-dark); }
    .chan-hours .channel-icon-badge { background: #fef2f2; color: var(--cca-red); }

    .channel-text-box h4 {
        margin: 0 0 4px;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .channel-text-box p {
        margin: 0;
        font-size: 0.88rem;
        color: #64748b;
        line-height: 1.5;
    }

    .channel-action-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--cca-navy);
        text-decoration: none;
        margin-top: 4px;
        transition: color 0.2s ease, transform 0.2s ease;
    }

    .channel-action-link:hover {
        color: var(--cca-gold-dark);
        transform: translateX(3px);
    }

    /* ---------------------------------------------------------
       4. TWO-COLUMN INQUIRY & DIRECTORY SECTION
       --------------------------------------------------------- */
    .contact-main-grid {
        display: grid;
        grid-template-columns: 1.25fr 0.95fr;
        gap: 36px;
        align-items: start;
    }

    /* Form Container */
    .inquiry-form-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 24px;
        padding: 36px;
        box-shadow: var(--cca-card-shadow);
    }

    .form-header-box {
        margin-bottom: 26px;
    }

    .form-header-box h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.55rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .form-header-box p {
        margin: 0;
        color: #64748b;
        font-size: 0.94rem;
    }

    .form-row-duo {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    .form-field-group {
        margin-bottom: 20px;
        position: relative;
    }

    .form-field-group label {
        display: block;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
        margin-bottom: 6px;
    }

    .input-icon-wrapper {
        position: relative;
    }

    .input-icon-wrapper input,
    .input-icon-wrapper select,
    .input-icon-wrapper textarea {
        width: 100%;
        padding: 12px 16px 12px 42px;
        border: 1.5px solid var(--cca-border);
        border-radius: 12px;
        font-size: 0.92rem;
        color: #1e293b;
        background: #f8fafc;
        transition: all 0.2s ease;
        outline: none;
        font-family: inherit;
    }

    .input-icon-wrapper textarea {
        padding-left: 42px;
        min-height: 120px;
        resize: vertical;
    }

    .input-icon-wrapper i {
        position: absolute;
        left: 14px;
        top: 14px;
        color: #94a3b8;
        width: 18px;
        height: 18px;
        pointer-events: none;
    }

    .input-icon-wrapper input:focus,
    .input-icon-wrapper select:focus,
    .input-icon-wrapper textarea:focus {
        background: #ffffff;
        border-color: var(--cca-navy);
        box-shadow: 0 0 0 4px rgba(20, 58, 145, 0.1);
    }

    .form-field-error {
        color: var(--cca-red);
        font-size: 0.8rem;
        font-weight: 600;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .form-alert-success {
        background: #eff6ff;
        border: 1.5px solid #143a91;
        color: #07095a;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.92rem;
        font-weight: 700;
    }

    .btn-submit-inquiry {
        width: 100%;
        padding: 14px 28px;
        background: var(--cca-navy);
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 0.95rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(20, 58, 145, 0.25);
        transition: all 0.25s ease;
    }

    .btn-submit-inquiry:hover {
        background: var(--cca-navy-dark);
        color: var(--cca-gold);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(20, 58, 145, 0.35);
    }

    /* Right Column: Department Directory */
    .departments-wrapper {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .department-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 22px 24px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        position: relative;
        overflow: hidden;
    }

    .department-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .dept-card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
    }

    .dept-icon-badge {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .dept-card-header h4 {
        margin: 0;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .dept-description {
        margin: 0 0 12px;
        font-size: 0.86rem;
        color: #64748b;
        line-height: 1.5;
    }

    .dept-contact-links {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 0.84rem;
    }

    .dept-contact-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #475569;
        text-decoration: none;
    }

    .dept-contact-item:hover {
        color: var(--cca-navy);
        font-weight: 600;
    }

    .dept-contact-item i {
        color: var(--cca-navy);
        width: 14px;
        height: 14px;
    }

    /* ---------------------------------------------------------
       5. CHATBOT ASSISTANT PROMPT CALLOUT
       --------------------------------------------------------- */
    .chatbot-callout-card {
        background: linear-gradient(135deg, #0b2361 0%, #143a91 100%);
        border-radius: 20px;
        padding: 24px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(20, 58, 145, 0.3);
        display: flex;
        align-items: center;
        gap: 18px;
    }

    .chatbot-callout-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #ffffff;
        padding: 3px;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .chatbot-callout-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    .chatbot-callout-text h4 {
        margin: 0 0 4px;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        color: #ffffff;
    }

    .chatbot-callout-text p {
        margin: 0 0 10px;
        font-size: 0.86rem;
        color: #e2e8f0;
        line-height: 1.5;
    }

    .btn-launch-chat {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--cca-gold);
        color: var(--cca-navy-dark);
        border: none;
        padding: 7px 16px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-launch-chat:hover {
        background: #ffe347;
        transform: translateY(-2px);
    }

    /* ---------------------------------------------------------
       6. CAMPUS VISITING GUIDE (STEPPER)
       --------------------------------------------------------- */
    .visiting-guide-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        margin-top: 30px;
    }

    .visiting-step-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 30px 24px;
        box-shadow: var(--cca-card-shadow);
        text-align: center;
        position: relative;
        transition: transform 0.25s ease;
    }

    .visiting-step-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
    }

    .step-number-bubble {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: var(--cca-navy);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-weight: 800;
        font-size: 1.15rem;
        margin: 0 auto 16px;
        box-shadow: 0 4px 12px rgba(20, 58, 145, 0.25);
    }

    .visiting-step-card:nth-child(2) .step-number-bubble { background: var(--cca-gold-dark); }
    .visiting-step-card:nth-child(3) .step-number-bubble { background: var(--cca-red); }

    .visiting-step-card h4 {
        margin: 0 0 10px;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .visiting-step-card p {
        margin: 0;
        font-size: 0.88rem;
        color: #64748b;
        line-height: 1.6;
    }

    /* ---------------------------------------------------------
       7. INTERACTIVE MAP & DIRECTIONS SECTION
       --------------------------------------------------------- */
    .map-section-wrapper {
        display: grid;
        grid-template-columns: 1.4fr 0.85fr;
        gap: 32px;
        align-items: stretch;
    }

    .map-embed-container {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 22px;
        overflow: hidden;
        box-shadow: var(--cca-card-shadow);
        min-height: 420px;
        position: relative;
    }

    .map-embed-container iframe {
        width: 100%;
        height: 100%;
        min-height: 420px;
        border: none;
        display: block;
    }

    .directions-info-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 22px;
        padding: 30px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .directions-info-card h4 {
        margin: 0 0 12px;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .directions-info-card p {
        color: #475569;
        font-size: 0.92rem;
        line-height: 1.65;
        margin-bottom: 18px;
    }

    .landmarks-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 24px;
    }

    .landmark-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.88rem;
        color: #334155;
    }

    .landmark-item i {
        color: var(--cca-navy);
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        margin-top: 3px;
    }

    /* ---------------------------------------------------------
       8. CALL TO ACTION BANNER
       --------------------------------------------------------- */
    .contact-cta-section {
        background: linear-gradient(135deg, var(--cca-navy-dark) 0%, var(--cca-navy) 100%);
        padding: 75px 0;
        position: relative;
        overflow: hidden;
        color: #ffffff;
    }

    .contact-cta-section::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            radial-gradient(circle at 10% 20%, rgba(255, 222, 27, 0.12) 0%, transparent 40%),
            radial-gradient(circle at 90% 80%, rgba(224, 19, 13, 0.12) 0%, transparent 40%);
        pointer-events: none;
    }

    .contact-cta-content {
        position: relative;
        z-index: 2;
        text-align: center;
        max-width: 780px;
        margin: 0 auto;
    }

    .contact-cta-content h2 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.85rem, 3.2vw, 2.6rem);
        font-weight: 800;
        margin: 0 0 16px;
    }

    .contact-cta-content p {
        color: #e2e8f0;
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 0 32px;
    }

    .contact-cta-actions {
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
       9. RESPONSIVE BREAKPOINTS
       --------------------------------------------------------- */
    @media (max-width: 1024px) {
        .channels-strip-grid {
            grid-template-columns: repeat(2, 1fr);
            margin-top: 20px;
        }

        .contact-main-grid {
            grid-template-columns: 1fr;
        }

        .map-section-wrapper {
            grid-template-columns: 1fr;
        }

        .visiting-guide-grid {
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

        .inquiry-form-card {
            padding: 24px 20px;
        }

        .form-row-duo {
            grid-template-columns: 1fr;
            gap: 0;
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

        .channels-strip-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="contact-page-wrapper">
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
                    <span class="current">Contact Us</span>
                </div>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <i data-lucide="map-pin" style="width: 15px; height: 15px; color: #cf0707;"></i>
                            <span data-cms-key="contact.hero_badge">{{ $cms['contact.hero_badge'] ?? 'Get in Touch & Campus Location' }}</span>
                        </div>
                    </div>
                </div>
                <h1 data-cms-key="contact.hero_title">{{ $cms['contact.hero_title'] ?? 'Contact Us' }}</h1>
                <div class="hero-tagline-quote" data-cms-key="contact.hero_quote">
                    &ldquo;{{ $cms['contact.hero_quote'] ?? "We are here to assist your family in every step of your child's educational journey." }}&rdquo;
                </div>
                <p data-cms-key="contact.hero_desc">
                    {{ $cms['contact.hero_desc'] ?? 'Reach out to Christ Centered Academy of Lipa City Inc. for enrollment inquiries, student records, campus tours, or general consultations. Our dedicated administrative team is ready to help.' }}
                </p>
                <div class="hero-action-group">
                    <a href="#contact-form-section" class="hero-scroll-btn">
                        <i data-lucide="send" style="width: 16px; height: 16px;"></i>
                        <span>Send a Message</span>
                    </a>
                    <a href="#campus-location" class="hero-secondary-btn">
                        <i data-lucide="map" style="width: 16px; height: 16px;"></i>
                        <span>Campus Location &amp; Map</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       KEY CHANNELS 4-CARD GRID
       ========================================================= --}}
    <section class="section-spacing-alt" id="channels" style="padding-top: 0;">
        <div class="container">
            <div class="channels-strip-grid">
                {{-- Campus Location --}}
                <div class="channel-card chan-location">
                    <div>
                        <div class="channel-icon-badge">
                            <i data-lucide="map-pin" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div class="channel-text-box" style="margin-top: 14px;">
                            <h4>Campus Location</h4>
                            <p>{{ $cms['general.address'] ?? 'X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas' }}</p>
                        </div>
                    </div>
                    <a href="#campus-location" class="channel-action-link">
                        <span>View on Map</span>
                        <i data-lucide="arrow-down" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>

                {{-- Phone Hotline --}}
                <div class="channel-card chan-phone">
                    <div>
                        <div class="channel-icon-badge">
                            <i data-lucide="phone-call" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div class="channel-text-box" style="margin-top: 14px;">
                            <h4>Telephone Hotline</h4>
                            <p>{{ $cms['general.phone'] ?? '(043) 404-9927' }}</p>
                        </div>
                    </div>
                    <a href="tel:{{ preg_replace('/[^0-9]/', '', $cms['general.phone'] ?? '0434049927') }}" class="channel-action-link">
                        <span>Call Campus Office</span>
                        <i data-lucide="phone" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>

                {{-- Official Email --}}
                <div class="channel-card chan-email">
                    <div>
                        <div class="channel-icon-badge">
                            <i data-lucide="mail" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div class="channel-text-box" style="margin-top: 14px;">
                            <h4>Official Email</h4>
                            <p>{{ $cms['general.email'] ?? 'ccalipainc@gmail.com' }}</p>
                        </div>
                    </div>
                    <a href="mailto:{{ $cms['general.email'] ?? 'ccalipainc@gmail.com' }}" class="channel-action-link">
                        <span>Send an Email</span>
                        <i data-lucide="send" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>

                {{-- Office Hours --}}
                <div class="channel-card chan-hours">
                    <div>
                        <div class="channel-icon-badge">
                            <i data-lucide="clock" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div class="channel-text-box" style="margin-top: 14px;">
                            <h4>Office Hours</h4>
                            <p data-cms-key="contact.office_hours">{{ $cms['contact.office_hours'] ?? 'Monday – Friday: 7:00 AM – 5:00 PM' }}</p>
                        </div>
                    </div>
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--cca-navy); display: flex; align-items: center; gap: 6px;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--cca-gold); box-shadow: 0 0 5px rgba(255, 222, 27, 0.8);"></span>
                        <span>Open for Inquiries</span>
                    </div>
                </div>
            </div>

            {{-- =========================================================
               TWO-COLUMN FORM & DEPARTMENT DIRECTORY
               ========================================================= --}}
            <div class="contact-main-grid" id="contact-form-section">
                {{-- Left: Premium Inquiry Form Card --}}
                <div class="inquiry-form-card">
                    <div class="form-header-box">
                        <span class="section-eyebrow" style="text-align: left; margin-bottom: 4px;">Online Assistance</span>
                        <h3 data-cms-key="contact.form_title">{{ $cms['contact.form_title'] ?? 'Send Us a Message' }}</h3>
                        <p data-cms-key="contact.form_subtitle">{{ $cms['contact.form_subtitle'] ?? 'Fill out the form below and our team will get back to you promptly.' }}</p>
                    </div>

                    @if(session('success'))
                        <div class="form-alert-success">
                            <i data-lucide="check-circle" style="width: 22px; height: 22px; flex-shrink: 0; color: var(--cca-navy);"></i>
                            <div>
                                <strong>Message Sent Successfully!</strong>
                                <p style="margin: 2px 0 0; font-size: 0.85rem; color: var(--cca-navy);">{{ session('success') }}</p>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('contact.store') }}" method="POST" id="cca-contact-form" toolname="submit_contact_inquiry" tooldescription="Submit an admissions, tuition, campus visit, or general inquiry message to Christ Centered Academy of Lipa City Inc.">
                        @csrf

                        <div class="form-row-duo">
                            <div class="form-field-group">
                                <label for="name">Full Name <span style="color: var(--cca-red);">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i data-lucide="user"></i>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Maria Santos">
                                </div>
                                @error('name')
                                    <div class="form-field-error"><i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> {{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-field-group">
                                <label for="email">Email Address <span style="color: var(--cca-red);">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i data-lucide="mail"></i>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="e.g. maria.santos@email.com">
                                </div>
                                @error('email')
                                    <div class="form-field-error"><i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> {{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-row-duo">
                            <div class="form-field-group">
                                <label for="subject">Inquiry Category <span style="color: var(--cca-red);">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i data-lucide="tag"></i>
                                    <select id="subject" name="subject" required>
                                        <option value="">Select an inquiry topic...</option>
                                        <option value="Enrollment Inquiry" {{ old('subject') == 'Enrollment Inquiry' ? 'selected' : '' }}>Enrollment &amp; Admissions</option>
                                        <option value="Tuition & Fees" {{ old('subject') == 'Tuition & Fees' ? 'selected' : '' }}>Tuition &amp; Payment Options</option>
                                        <option value="Campus Visit" {{ old('subject') == 'Campus Visit' ? 'selected' : '' }}>Campus Visit / Tour Request</option>
                                        <option value="Academic Programs" {{ old('subject') == 'Academic Programs' ? 'selected' : '' }}>Academic Programs &amp; Curriculum</option>
                                        <option value="Student Records" {{ old('subject') == 'Student Records' ? 'selected' : '' }}>Student Records / Form 137 Request</option>
                                        <option value="General Inquiry" {{ old('subject') == 'General Inquiry' ? 'selected' : '' }}>General Inquiries</option>
                                        <option value="Other" {{ old('subject') == 'Other' ? 'selected' : '' }}>Other Concerns</option>
                                    </select>
                                </div>
                                @error('subject')
                                    <div class="form-field-error"><i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> {{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-field-group">
                                <label for="grade_level">Grade Level of Interest <span style="color: #94a3b8; font-weight: normal;">(Optional)</span></label>
                                <div class="input-icon-wrapper">
                                    <i data-lucide="graduation-cap"></i>
                                    <select id="grade_level" name="grade_level">
                                        <option value="">Select grade level...</option>
                                        <option value="Kindergarten">Kindergarten</option>
                                        <option value="Primary (Grades 1-3)">Primary (Grades 1–3)</option>
                                        <option value="Intermediate (Grades 4-6)">Intermediate (Grades 4–6)</option>
                                        <option value="Multiple Children">Multiple Children</option>
                                        <option value="Not Applicable">Not Applicable</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-field-group">
                            <label for="message">Detailed Message <span style="color: var(--cca-red);">*</span></label>
                            <div class="input-icon-wrapper">
                                <i data-lucide="message-square"></i>
                                <textarea id="message" name="message" required placeholder="Please write your questions, campus visit preference, or details here...">{{ old('message') }}</textarea>
                            </div>
                            @error('message')
                                <div class="form-field-error"><i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        <x-turnstile />

                        <button type="submit" class="btn-submit-inquiry">
                            <i data-lucide="send" style="width: 18px; height: 18px;"></i>
                            <span>Submit Message</span>
                        </button>
                    </form>
                </div>

                {{-- Right: Department Directory & Chatbot Assistant Callout --}}
                <div class="departments-wrapper" id="directory">
                    {{-- 24/7 AI Chatbot Assistant Callout Card --}}
                    <div class="chatbot-callout-card">
                        <div class="chatbot-callout-avatar">
                            <img src="{{ asset('images/chatbot.gif') }}" alt="CCA Assistant">
                        </div>
                        <div class="chatbot-callout-text">
                            <h4>Instant Answers via Chatbot</h4>
                            <p>Have questions on school rules, requirements, or schedules? Our AI assistant is online 24/7 to help.</p>
                            <button type="button" class="btn-launch-chat" onclick="openChatbot()">
                                <i data-lucide="message-circle" style="width: 14px; height: 14px;"></i>
                                <span>Open Virtual Assistant</span>
                            </button>
                        </div>
                    </div>

                    {{-- Registrar & Admissions --}}
                    <div class="department-card">
                        <div class="dept-card-header">
                            <div class="dept-icon-badge">
                                <i data-lucide="clipboard-check" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 data-cms-key="contact.dept_admissions_title">{{ $cms['contact.dept_admissions_title'] ?? 'Admissions & Registrar' }}</h4>
                            </div>
                        </div>
                        <p class="dept-description" data-cms-key="contact.dept_admissions_desc">
                            {{ $cms['contact.dept_admissions_desc'] ?? 'Assists with enrollment applications, transferee credentials, Form 137/138 requests, and birth certificate verification.' }}
                        </p>
                        <div class="dept-contact-links">
                            <a href="mailto:{{ $cms['general.email'] ?? 'ccalipainc@gmail.com' }}" class="dept-contact-item">
                                <i data-lucide="mail"></i>
                                <span>{{ $cms['general.email'] ?? 'ccalipainc@gmail.com' }}</span>
                            </a>
                            <a href="tel:{{ preg_replace('/[^0-9]/', '', $cms['general.phone'] ?? '0434049927') }}" class="dept-contact-item">
                                <i data-lucide="phone"></i>
                                <span>{{ $cms['general.phone'] ?? '(043) 404-9927' }}</span>
                            </a>
                        </div>
                    </div>

                    {{-- Accounting & Cashier --}}
                    <div class="department-card">
                        <div class="dept-card-header">
                            <div class="dept-icon-badge" style="background: rgba(212, 168, 67, 0.12); color: var(--cca-gold-dark);">
                                <i data-lucide="credit-card" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 data-cms-key="contact.dept_finance_title">{{ $cms['contact.dept_finance_title'] ?? 'Accounting & Cashier' }}</h4>
                            </div>
                        </div>
                        <p class="dept-description" data-cms-key="contact.dept_finance_desc">
                            {{ $cms['contact.dept_finance_desc'] ?? 'Handles tuition fee assessments, sibling discounts, payment plans (Annual, Semi-Annual, Quarterly, Monthly), and official receipts.' }}
                        </p>
                        <div class="dept-contact-links">
                            <div class="dept-contact-item">
                                <i data-lucide="calendar"></i>
                                <span>Payment Hours: Mon–Fri, 8:00 AM – 4:00 PM</span>
                            </div>
                        </div>
                    </div>

                    {{-- Principal's Office --}}
                    <div class="department-card">
                        <div class="dept-card-header">
                            <div class="dept-icon-badge" style="background: rgba(207, 7, 7, 0.1); color: var(--cca-red);">
                                <i data-lucide="award" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 data-cms-key="contact.dept_academic_title">{{ $cms['contact.dept_academic_title'] ?? 'Principal & Academic Affairs' }}</h4>
                            </div>
                        </div>
                        <p class="dept-description" data-cms-key="contact.dept_academic_desc">
                            {{ $cms['contact.dept_academic_desc'] ?? 'Provides guidance on DepEd K-12 curriculum alignment, Christian education philosophy, teacher appointments, and student discipline.' }}
                        </p>
                        <div class="dept-contact-links">
                            <div class="dept-contact-item">
                                <i data-lucide="map-pin"></i>
                                <span>Main Administrative Wing, Inosluban Campus</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       CAMPUS VISITING GUIDE
       ========================================================= --}}
    <section class="section-spacing" id="visiting-guide">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Campus Visit Protocol</span>
                <h2 class="section-heading">Planning Your Campus Tour</h2>
                <p class="section-subheading">
                    We welcome prospective families to tour our facilities, meet our teachers, and experience the Christ-centered environment firsthand.
                </p>
            </div>

            <div class="visiting-guide-grid">
                <div class="visiting-step-card">
                    <div class="step-number-bubble">1</div>
                    <h4 data-cms-key="contact.visit_step_1_title">{{ $cms['contact.visit_step_1_title'] ?? 'Schedule an Appointment' }}</h4>
                    <p data-cms-key="contact.visit_step_1_desc">
                        {{ $cms['contact.visit_step_1_desc'] ?? 'Submit the online contact form above or call our office to choose a convenient visiting date.' }}
                    </p>
                </div>

                <div class="visiting-step-card">
                    <div class="step-number-bubble">2</div>
                    <h4 data-cms-key="contact.visit_step_2_title">{{ $cms['contact.visit_step_2_title'] ?? 'Campus Gate Registration' }}</h4>
                    <p data-cms-key="contact.visit_step_2_desc">
                        {{ $cms['contact.visit_step_2_desc'] ?? 'Upon arrival at Purok 1, Inosluban, present a valid government-issued ID at Gate 1 Security to receive a visitor’s pass.' }}
                    </p>
                </div>

                <div class="visiting-step-card">
                    <div class="step-number-bubble">3</div>
                    <h4 data-cms-key="contact.visit_step_3_title">{{ $cms['contact.visit_step_3_title'] ?? 'Guided Tour & Consultation' }}</h4>
                    <p data-cms-key="contact.visit_step_3_desc">
                        {{ $cms['contact.visit_step_3_desc'] ?? 'Our admissions coordinator will guide your family through our classrooms, chapel, playground, and discuss grade level options.' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       LOCATION & INTERACTIVE MAP SECTION
       ========================================================= --}}
    <section class="section-spacing-alt" id="campus-location">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Find Us in Lipa City</span>
                <h2 class="section-heading">Campus Location &amp; Map</h2>
                <p class="section-subheading">
                    Located at {{ $cms['general.address'] ?? 'X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas' }} — easily accessible from major highways and nearby subdivisions.
                </p>
            </div>

            <div class="map-section-wrapper">
                {{-- Interactive Leaflet Campus Map Container --}}
                <div class="map-embed-container">
                    {{-- Map Quick View Toolbar --}}
                    <div class="map-quick-toolbar" id="map-quick-toolbar">
                        <button type="button" class="map-tool-btn active" id="btn-layer-streets" onclick="switchCcaMapLayer('streets')">
                            <span class="btn-accent">★</span>
                            <span>Streets</span>
                        </button>
                        <button type="button" class="map-tool-btn" id="btn-layer-satellite" onclick="switchCcaMapLayer('satellite')">
                            <span>Satellite</span>
                        </button>
                        <button type="button" class="map-tool-btn" onclick="recenterCcaMap()" title="Recenter on CCA Campus">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/></svg>
                            <span>Recenter</span>
                        </button>
                    </div>

                    {{-- Immediate Pre-rendered Campus Location Card (Guarantees zero blank screen while Leaflet loads or if tiles are offline) --}}
                    <div id="cca-map-loading-view">
                        <div style="position: relative; width: 68px; height: 68px; margin-bottom: 16px; display: flex; align-items: center; justify-content: center;">
                            <div style="position: absolute; inset: 0; border-radius: 50%; background: rgba(220, 38, 38, 0.15); animation: ccaMapSpinPulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;"></div>
                            <div style="width: 52px; height: 52px; border-radius: 50%; background: #07095a; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 20px rgba(7, 9, 90, 0.3);">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#f4d03f" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3" fill="#ffffff"/></svg>
                            </div>
                        </div>
                        <span style="display: inline-block; background: #e0e7ff; color: #1e3a8a; font-weight: 800; font-size: 0.72rem; letter-spacing: 0.5px; text-transform: uppercase; padding: 4px 12px; border-radius: 9999px; margin-bottom: 8px;">Official Campus Coordinates</span>
                        <h4 style="color: #07095a; font-weight: 800; margin: 0 0 6px 0; font-size: 1.25rem;">Christ Centered Academy</h4>
                        <p style="color: #64748b; font-size: 0.88rem; max-width: 380px; margin: 0 0 6px 0; line-height: 1.4;">
                            {{ $cms['general.address'] ?? 'X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas' }}
                        </p>
                        <div style="font-size: 0.78rem; color: #475569; margin-bottom: 18px;">
                            <code>13.977559° N, 121.170747° E</code> &bull; Plus Code: <strong style="color: #07095a;">X5HC+28F</strong>
                        </div>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                            <a href="https://www.google.com/maps/search/?api=1&query=X5HC%2B28F%2C+Purok+1+Brgy%2C+Lipa City%2C+4217+Batangas" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 6px; background: #07095a; color: #ffffff; padding: 9px 18px; border-radius: 8px; font-weight: 700; font-size: 0.84rem; text-decoration: none; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);">
                                <span>Open in Google Maps</span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            </a>
                            <a href="https://www.waze.com/ul?ll=13.977559,121.170747&navigate=yes" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 6px; background: #00d6ff; color: #07095a; padding: 9px 18px; border-radius: 8px; font-weight: 800; font-size: 0.84rem; text-decoration: none; box-shadow: 0 4px 12px rgba(0, 214, 255, 0.25);">
                                <span>Waze Navigation</span>
                            </a>
                        </div>
                    </div>

                    {{-- Map Div for Interactive Leaflet Campus Map Canvas --}}
                    <div id="cca-campus-map"></div>
                </div>

                {{-- Landmarks & Directions --}}
                <div class="directions-info-card">
                    <div>
                        <div style="background: rgba(7, 9, 90, 0.04); border: 1.5px solid rgba(7, 9, 90, 0.12); border-radius: 12px; padding: 14px 16px; margin-bottom: 18px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 6px; background: #fee2e2; color: #dc2626;">
                                    <i data-lucide="map-pin" style="width: 14px; height: 14px;"></i>
                                </span>
                                <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: #07095a; letter-spacing: 0.5px;">Campus Address &amp; Plus Code</span>
                            </div>
                            <div style="font-size: 0.95rem; font-weight: 800; color: #07095a; line-height: 1.35;">
                                {{ $cms['general.address'] ?? 'X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas' }}
                            </div>
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 6px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <span>Google Plus Code:</span>
                                <code style="background: #e0e7ff; color: #1e3a8a; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 0.8rem; font-family: monospace;">X5HC+28F</code>
                            </div>
                        </div>

                        <h4>How to Reach Our Campus</h4>
                        <p>
                            Christ Centered Academy is situated within Barangay Inosluban, providing a secure, quiet, and conducive learning atmosphere for young children.
                        </p>

                        <div class="landmarks-list">
                            <div class="landmark-item">
                                <i data-lucide="navigation"></i>
                                <div>
                                    <strong>From Ayala Highway / Star Tollway:</strong>
                                    <div style="font-size: 0.83rem; color: #64748b;">Take the Inosluban access road toward Purok 1. Look for CCA school directional signage.</div>
                                </div>
                            </div>

                            <div class="landmark-item">
                                <i data-lucide="car"></i>
                                <div>
                                    <strong>Parking Facilities:</strong>
                                    <div style="font-size: 0.83rem; color: #64748b;">Designated visitor parking bays are available right beside the main campus gate.</div>
                                </div>
                            </div>

                            <div class="landmark-item">
                                <i data-lucide="bus"></i>
                                <div>
                                    <strong>Public Transit:</strong>
                                    <div style="font-size: 0.83rem; color: #64748b;">Local tricycles and jeepneys from Lipa City proper service the Inosluban route continuously.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($cms['general.address'] ?? 'X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas') }}" target="_blank" rel="noopener noreferrer" class="hero-scroll-btn" style="justify-content: center; width: 100%;">
                        <i data-lucide="external-link" style="width: 16px; height: 16px;"></i>
                        <span>Open in Google Maps App</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       CALL TO ACTION BANNER
       ========================================================= --}}
    <section class="contact-cta-section">
        <div class="container">
            <div class="contact-cta-content">
                <h2 data-cms-key="contact.cta_title">{{ $cms['contact.cta_title'] ?? 'Ready to Start Your Child’s Journey at CCA?' }}</h2>
                <p data-cms-key="contact.cta_body">
                    {{ $cms['contact.cta_body'] ?? 'Join a nurturing academic community dedicated to spiritual growth, moral integrity, and academic excellence from Kindergarten to Grade 6.' }}
                </p>
                <div class="contact-cta-actions">
                    <a href="{{ route('admissions') }}" class="cta-btn-gold">
                        <i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i>
                        <span>Explore Admissions Guide</span>
                    </a>
                    <a href="{{ route('programs') }}" class="cta-btn-outline">
                        <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                        <span>Academic Programs</span>
                    </a>
                    <a href="{{ route('handbook') }}" class="cta-btn-outline">
                        <i data-lucide="shield" style="width: 18px; height: 18px;"></i>
                        <span>Student Handbook</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Faith Band --}}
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
        ['id' => 'channels', 'label' => 'Key Channels', 'icon' => 'phone-call', 'color' => 'icon-navy'],
        ['id' => 'contact-form-section', 'label' => 'Send Message', 'icon' => 'mail', 'color' => 'icon-red'],
        ['id' => 'visiting-guide', 'label' => 'Visiting Guide', 'icon' => 'calendar-clock', 'color' => 'icon-yellow'],
        ['id' => 'campus-location', 'label' => 'Campus Location', 'icon' => 'map-pin', 'color' => 'icon-navy'],
    ]
])

{{-- Chatbot Trigger Script --}}
<script>
    function openChatbot() {
        const toggleBtn = document.getElementById('chatbot-toggle');
        const chatWindow = document.getElementById('chatbot-window');
        if (toggleBtn && chatWindow) {
            if (!chatWindow.classList.contains('active')) {
                toggleBtn.click();
            }
            // Scroll to chatbot window on mobile
            if (window.innerWidth < 768) {
                chatWindow.scrollIntoView({ behavior: 'smooth' });
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>

@push('scripts')
{{-- Primary Leaflet Library from Cloudflare CDN --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function() {
    const lat = 13.977559;
    const lng = 121.170747;
    let ccaMapInstance = null;
    let streetTileLayer = null;
    let satelliteTileLayer = null;

    function buildCcaMap() {
        const container = document.getElementById('cca-campus-map');
        if (!container || ccaMapInstance) return;

        // Clear initial loading view
        container.innerHTML = '';

        try {
            ccaMapInstance = L.map('cca-campus-map', {
                center: [lat, lng],
                zoom: 17,
                minZoom: 6,
                maxZoom: 19,
                scrollWheelZoom: false,
                attributionControl: true
            });

            // Primary Streets Layer: CARTO Voyager (fast, crisp, high-DPI, authenticated via CARTO API key)
            @php
                $cartoApiKey = config('services.carto.key') ?: env('CARTO_API_KEY', '');
            @endphp
            const cartoKey = @json($cartoApiKey);
            const cartoUrl = cartoKey
                ? 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png?key=' + encodeURIComponent(cartoKey)
                : 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png';

            streetTileLayer = L.tileLayer(cartoUrl, {
                subdomains: 'abcd',
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions" target="_blank" rel="noopener">CARTO</a>'
            });

            // Resilient Fallback to OpenStreetMap if CARTO encounters connection/rate-limit blocks
            streetTileLayer.on('tileerror', function() {
                if (!streetTileLayer._hasFallenBack) {
                    streetTileLayer._hasFallenBack = true;
                    streetTileLayer.setUrl('https://tile.openstreetmap.org/{z}/{x}/{y}.png');
                }
            });

            streetTileLayer.addTo(ccaMapInstance);

            // Satellite Layer: Esri World Imagery (high-resolution aerial photography)
            satelliteTileLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
            });

            // Custom Branded CCA Pin (Navy Crest with Golden Border & DepEd Badge)
            const ccaIcon = L.divIcon({
                className: 'cca-custom-map-icon',
                iconSize: [48, 56],
                iconAnchor: [24, 56],
                popupAnchor: [0, -56],
                html: `
                    <div class="cca-marker-wrapper">
                        <div class="cca-marker-pulse"></div>
                        <svg class="cca-marker-svg" width="48" height="56" viewBox="0 0 48 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M24 0C10.745 0 0 10.745 0 24C0 39 24 56 24 56C24 56 48 39 48 24C48 10.745 37.255 0 24 0Z" fill="#07095a" stroke="#f4d03f" stroke-width="2.5"/>
                            <circle cx="24" cy="22" r="14" fill="#ffffff"/>
                            <path d="M24 12V32M16 18H32" stroke="#dc2626" stroke-width="2.5" stroke-linecap="round"/>
                            <circle cx="24" cy="22" r="6" fill="#f4d03f"/>
                            <text x="24" y="25" font-family="'Outfit', sans-serif" font-weight="900" font-size="7" fill="#07095a" text-anchor="middle">CCA</text>
                        </svg>
                    </div>
                `
            });

            const marker = L.marker([lat, lng], {
                icon: ccaIcon,
                title: 'Christ Centered Academy of Lipa City Inc.'
            }).addTo(ccaMapInstance);

            const popupContent = `
                <div style="font-family: inherit; padding: 6px 4px; min-width: 230px;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 5px;">
                        <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #16a34a;"></span>
                        <span style="font-size: 0.72rem; text-transform: uppercase; font-weight: 800; color: #07095a; letter-spacing: 0.4px;">Official Campus Location</span>
                    </div>
                    <strong style="color: #07095a; font-size: 1rem; display: block; line-height: 1.25; margin-bottom: 3px;">Christ Centered Academy</strong>
                    <div style="font-size: 0.78rem; color: #475569; margin: 0 0 8px 0; line-height: 1.35;">
                        X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas
                    </div>
                    <div style="font-size: 0.72rem; color: #64748b; margin-bottom: 10px;">
                        Plus Code: <strong style="color: #07095a;">X5HC+28F</strong> &bull; DepEd Recognized
                    </div>
                    <div style="display: flex; gap: 6px;">
                        <a href="https://www.google.com/maps/search/?api=1&query=X5HC%2B28F%2C+Purok+1+Brgy%2C+Lipa+City%2C+4217+Batangas" target="_blank" rel="noopener noreferrer" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.76rem; font-weight: 700; color: #ffffff; text-decoration: none; background: #07095a; padding: 6px 10px; border-radius: 6px; transition: background 0.15s ease;">
                            <span>Directions</span> &rarr;
                        </a>
                        <a href="https://www.waze.com/ul?ll=13.977559,121.170747&navigate=yes" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; justify-content: center; font-size: 0.76rem; font-weight: 800; color: #07095a; text-decoration: none; background: #e0f2fe; border: 1px solid #bae6fd; padding: 6px 10px; border-radius: 6px;">
                            <span>Waze</span>
                        </a>
                    </div>
                </div>
            `;

            marker.bindPopup(popupContent, { className: 'cca-map-popup' }).openPopup();

            // Invalidate size after rendering to avoid grey/blank tiles
            setTimeout(() => { if (ccaMapInstance) ccaMapInstance.invalidateSize(); }, 200);
            setTimeout(() => { if (ccaMapInstance) ccaMapInstance.invalidateSize(); }, 600);
            window.addEventListener('resize', () => { if (ccaMapInstance) ccaMapInstance.invalidateSize(); });

        } catch (e) {
            console.error('Leaflet initialization error:', e);
            // On error, the fallback view is preserved
        }
    }

    // Exposed helpers for toolbar buttons
    window.switchCcaMapLayer = function(layerType) {
        if (!ccaMapInstance || !streetTileLayer || !satelliteTileLayer) return;
        const btnStreets = document.getElementById('btn-layer-streets');
        const btnSatellite = document.getElementById('btn-layer-satellite');

        if (layerType === 'satellite') {
            if (ccaMapInstance.hasLayer(streetTileLayer)) ccaMapInstance.removeLayer(streetTileLayer);
            if (!ccaMapInstance.hasLayer(satelliteTileLayer)) ccaMapInstance.addLayer(satelliteTileLayer);
            if (btnStreets) btnStreets.classList.remove('active');
            if (btnSatellite) btnSatellite.classList.add('active');
        } else {
            if (ccaMapInstance.hasLayer(satelliteTileLayer)) ccaMapInstance.removeLayer(satelliteTileLayer);
            if (!ccaMapInstance.hasLayer(streetTileLayer)) ccaMapInstance.addLayer(streetTileLayer);
            if (btnSatellite) btnSatellite.classList.remove('active');
            if (btnStreets) btnStreets.classList.add('active');
        }
    };

    window.recenterCcaMap = function() {
        if (!ccaMapInstance) return;
        ccaMapInstance.flyTo([lat, lng], 17, { duration: 1.2 });
    };

    // Resilient boot loader
    function bootMap() {
        if (typeof L !== 'undefined') {
            buildCcaMap();
            return;
        }

        // Fallback CDN loaders if cdnjs was blocked or delayed
        const cdnFallbacks = [
            'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
        ];

        let index = 0;
        function tryNextCdn() {
            if (typeof L !== 'undefined') {
                buildCcaMap();
                return;
            }
            if (index >= cdnFallbacks.length) return; // Keep loading view active

            const s = document.createElement('script');
            s.src = cdnFallbacks[index++];
            s.onload = () => {
                if (typeof L !== 'undefined') buildCcaMap();
            };
            s.onerror = tryNextCdn;
            document.head.appendChild(s);
        }

        tryNextCdn();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootMap);
    } else {
        bootMap();
    }
})();
</script>
@endpush
@endsection
