@extends('layouts.app')

@section('title', 'About Us | Christ Centered Academy of Lipa City, Inc.')
@section('meta_description', 'Learn about Christ Centered Academy of Lipa City Inc. (CCALCI) — our history, mission, vision, core values, seal symbolism, educational philosophy, and Christ-centered commitment from Kindergarten to Grade 6 in Lipa City, Batangas.')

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
            'name' => 'About Us',
            'item' => route('about'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       ABOUT US — CCA OFFICIAL BRAND DESIGN SYSTEM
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

    .about-page-wrapper {
        background-color: #ffffff;
        color: #334155;
        overflow-x: hidden;
    }

    /* ---------------------------------------------------------
       1. HERO SECTION
       --------------------------------------------------------- */
    .page-hero {
        min-height: 520px;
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
        justify-content: flex-start;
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

    /* ---------------------------------------------------------
       2. GLOBAL SECTION UTILITIES
       --------------------------------------------------------- */
    .section-spacing {
        padding: 85px 0;
    }

    .section-spacing-alt {
        padding: 85px 0;
        background: var(--cca-bg-soft);
    }

    .section-title-wrap {
        text-align: center;
        margin-bottom: 50px;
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
        font-size: clamp(1.85rem, 3vw, 2.5rem);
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
       SECTION 2: WHO WE ARE
       --------------------------------------------------------- */
    .who-we-are-layout {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        gap: 50px;
        align-items: center;
    }

    .who-content-box h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.75rem;
        font-weight: 800;
        margin-bottom: 16px;
        line-height: 1.3;
    }

    .who-content-box p {
        color: #475569;
        font-size: 1.02rem;
        line-height: 1.7;
        margin-bottom: 18px;
    }

    .who-badge-callout {
        background: #fdfbf7;
        border-left: 4px solid var(--cca-gold-dark);
        padding: 16px 20px;
        border-radius: 0 12px 12px 0;
        margin-top: 24px;
        font-size: 0.95rem;
        color: #334155;
    }

    .who-badge-callout strong {
        color: var(--cca-navy);
    }

    .dimensions-quad-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .dimension-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 24px 20px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 10px;
        position: relative;
        overflow: hidden;
    }

    .dimension-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
    }

    .dimension-card.dim-wisdom::before { background: linear-gradient(90deg, #143a91, #3b82f6); }
    .dimension-card.dim-stature::before { background: linear-gradient(90deg, #07095a, #143a91); }
    .dimension-card.dim-god::before { background: linear-gradient(90deg, #d4a843, #ffde1b); }
    .dimension-card.dim-men::before { background: linear-gradient(90deg, #cf0707, #e0130d); }

    .dimension-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .dimension-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .dim-wisdom .dimension-icon-wrap { background: #eff6ff; color: var(--cca-navy); }
    .dim-stature .dimension-icon-wrap { background: #f0f4ff; color: var(--cca-navy-dark); }
    .dim-god .dimension-icon-wrap { background: #fefce8; color: var(--cca-gold-dark); }
    .dim-men .dimension-icon-wrap { background: #fef2f2; color: var(--cca-red); }

    .dimension-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.12rem;
        font-weight: 800;
        margin: 0;
    }

    .dimension-card p {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 3: OUR STORY (TIMELINE)
       --------------------------------------------------------- */
    .history-timeline-grid {
        display: grid;
        grid-template-columns: 1.2fr 0.8fr;
        gap: 50px;
        align-items: start;
    }

    .timeline-stream {
        position: relative;
        padding-left: 36px;
    }

    .timeline-stream::before {
        content: '';
        position: absolute;
        left: 14px;
        top: 10px;
        bottom: 10px;
        width: 3px;
        background: linear-gradient(180deg, var(--cca-navy) 0%, var(--cca-gold-dark) 50%, var(--cca-red) 100%);
        border-radius: 4px;
    }

    .timeline-card {
        position: relative;
        margin-bottom: 26px;
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 16px;
        padding: 22px 24px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .timeline-card:last-child {
        margin-bottom: 0;
    }

    .timeline-card:hover {
        transform: translateX(4px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .timeline-node-marker {
        position: absolute;
        left: -36px;
        top: 24px;
        width: 25px;
        height: 25px;
        border-radius: 50%;
        background: #ffffff;
        border: 3px solid var(--cca-navy);
        box-shadow: 0 0 0 4px rgba(20, 58, 145, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }

    .timeline-node-marker::after {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--cca-navy);
    }

    .timeline-card:nth-child(even) .timeline-node-marker { border-color: var(--cca-gold-dark); }
    .timeline-card:nth-child(even) .timeline-node-marker::after { background: var(--cca-gold-dark); }
    .timeline-card:nth-child(3n) .timeline-node-marker { border-color: var(--cca-red); }
    .timeline-card:nth-child(3n) .timeline-node-marker::after { background: var(--cca-red); }

    .timeline-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
        flex-wrap: wrap;
        gap: 8px;
    }

    .timeline-year-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        font-weight: 800;
        font-size: 0.8rem;
        border-radius: 6px;
        letter-spacing: 0.02em;
    }

    .timeline-title {
        color: var(--cca-navy-dark);
        font-size: 1.08rem;
        font-weight: 800;
        margin: 0;
    }

    .timeline-desc {
        color: #475569;
        font-size: 0.92rem;
        line-height: 1.6;
        margin: 0;
    }

    .history-gallery {
        display: flex;
        flex-direction: column;
        gap: 24px;
        position: sticky;
        top: 110px;
    }

    .history-img-box {
        background: #ffffff;
        border-radius: 18px;
        overflow: hidden;
        border: 1px solid var(--cca-border);
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .history-img-box:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
    }

    .history-img-box img {
        width: 100%;
        height: 220px;
        object-fit: cover;
        display: block;
    }

    .history-img-caption {
        padding: 14px 18px;
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
        border-top: 1px solid #f1f5f9;
    }

    .history-img-caption i {
        color: var(--cca-gold-dark);
        flex-shrink: 0;
    }

    .history-faith-quote {
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.04) 0%, rgba(255, 222, 27, 0.08) 100%);
        border: 1px dashed var(--cca-gold-dark);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
    }

    .history-faith-quote p {
        font-family: 'Playfair Display', Georgia, serif;
        font-style: italic;
        font-size: 0.95rem;
        color: var(--cca-navy-dark);
        margin: 0 0 6px;
    }

    .history-faith-quote span {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--cca-gold-dark);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    /* ---------------------------------------------------------
       SECTION 4: CHRIST AT THE CENTER (INSTITUTIONAL VERSE)
       --------------------------------------------------------- */
    .christ-center-section {
        background: linear-gradient(135deg, var(--cca-navy-dark) 0%, var(--cca-navy-deep) 100%);
        color: #ffffff;
        padding: 85px 0;
        position: relative;
        overflow: hidden;
    }

    .christ-center-section::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 340px;
        height: 340px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.14) 0%, rgba(255, 222, 27, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .christ-center-section::after {
        content: '';
        position: absolute;
        bottom: -50px;
        left: -50px;
        width: 280px;
        height: 280px;
        background: radial-gradient(circle, rgba(224, 19, 13, 0.12) 0%, rgba(224, 19, 13, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .christ-center-box {
        max-width: 920px;
        margin: 0 auto;
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .verse-cross-icon {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: rgba(255, 222, 27, 0.15);
        border: 2px solid var(--cca-gold);
        color: var(--cca-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
    }

    .christ-center-box blockquote {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(1.45rem, 2.6vw, 2.15rem);
        font-style: italic;
        line-height: 1.5;
        color: #ffffff;
        margin: 0 0 16px;
    }

    .christ-center-box cite {
        display: block;
        color: var(--cca-gold);
        font-family: 'Outfit', sans-serif;
        font-size: 1.05rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-style: normal;
        margin-bottom: 30px;
    }

    .christ-center-desc {
        color: #cbd5e1;
        font-size: 1.02rem;
        line-height: 1.8;
        max-width: 820px;
        margin: 0 auto;
    }

    /* ---------------------------------------------------------
       SECTION 5: OUR VISION & MISSION
       --------------------------------------------------------- */
    .vision-mission-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 32px;
    }

    .vm-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 38px 32px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .vm-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
    }

    .vm-card.vision::before { background: linear-gradient(90deg, var(--cca-navy), #2563eb); }
    .vm-card.mission::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }

    .vm-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
    }

    .vm-badge-icon {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }

    .vision .vm-badge-icon { background: #eff6ff; color: var(--cca-navy); border: 1px solid #bfdbfe; }
    .mission .vm-badge-icon { background: #fefce8; color: var(--cca-gold-dark); border: 1px solid #fef08a; }

    .vm-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.6rem;
        font-weight: 800;
        margin: 0 0 14px;
    }

    .vm-card p {
        color: #475569;
        font-size: 1.02rem;
        line-height: 1.7;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 6: OUR CORE VALUES (8-CARD GRID)
       --------------------------------------------------------- */
    .values-8-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }

    .value-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 26px 22px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .value-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: var(--cca-gold-dark);
    }

    .value-card-header {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .value-icon-circle {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.25s ease, color 0.25s ease;
    }

    .value-card:hover .value-icon-circle {
        background: var(--cca-navy);
        color: #ffffff;
    }

    .value-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.15rem;
        font-weight: 800;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    .value-card p {
        color: #475569;
        font-size: 0.88rem;
        line-height: 1.6;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 7: WHAT MAKES CCA DIFFERENT?
       --------------------------------------------------------- */
    .different-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }

    .different-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 30px 24px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .different-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .diff-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .diff-icon-box.blue { background: #eff6ff; color: var(--cca-navy); }
    .diff-icon-box.gold { background: #fefce8; color: var(--cca-gold-dark); }
    .diff-icon-box.navy-alt { background: #f0f4ff; color: var(--cca-navy-dark); }
    .diff-icon-box.red { background: #fef2f2; color: var(--cca-red); }

    .different-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.18rem;
        font-weight: 800;
        margin: 0;
        line-height: 1.35;
    }

    .different-card p {
        color: #64748b;
        font-size: 0.9rem;
        line-height: 1.6;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 8: EDUCATIONAL PHILOSOPHY
       --------------------------------------------------------- */
    .philosophy-pillars-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 26px;
    }

    .pillar-box {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 30px 24px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .pillar-box:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
    }

    .pillar-box-top {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
    }

    .pillar-icon-circle {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .pillar-box h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
        line-height: 1.35;
    }

    .pillar-box p {
        color: #64748b;
        font-size: 0.9rem;
        line-height: 1.6;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 9: THE CCA SEAL & SYMBOLISM
       --------------------------------------------------------- */
    .seal-layout {
        display: grid;
        grid-template-columns: 0.85fr 1.15fr;
        gap: 50px;
        align-items: center;
    }

    .seal-visual-card {
        background: radial-gradient(circle at center, rgba(20, 58, 145, 0.06) 0%, rgba(255, 255, 255, 1) 75%);
        border: 1px solid var(--cca-border);
        border-radius: 24px;
        padding: 45px 30px;
        text-align: center;
        box-shadow: var(--cca-card-shadow);
        position: relative;
    }

    .seal-visual-card img {
        width: 190px;
        height: 190px;
        object-fit: contain;
        margin: 0 auto 22px;
        filter: drop-shadow(0 12px 24px rgba(20, 58, 145, 0.18));
        transition: transform 0.3s ease;
    }

    .seal-visual-card:hover img {
        transform: scale(1.05);
    }

    .seal-visual-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.3rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .seal-visual-card span {
        color: var(--cca-gold-dark);
        font-size: 0.85rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .seal-symbols-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .symbol-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 16px;
        padding: 20px 22px;
        transition: all 0.25s ease;
        display: flex;
        gap: 16px;
        align-items: flex-start;
    }

    .symbol-card:hover {
        border-color: #cbd5e1;
        box-shadow: var(--cca-card-shadow);
        transform: translateX(4px);
    }

    .symbol-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .symbol-icon-wrap.navy { background: #eff6ff; color: var(--cca-navy); }
    .symbol-icon-wrap.red { background: #fef2f2; color: var(--cca-red); }
    .symbol-icon-wrap.yellow { background: #fefce8; color: #ca8a04; }
    .symbol-icon-wrap.orange { background: #fff7ed; color: #ea580c; }
    .symbol-icon-wrap.gold { background: #faf5ff; color: #7c3aed; }

    .symbol-body h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.05rem;
        font-weight: 800;
        margin: 0 0 4px;
    }

    .symbol-body p {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 10: OUR GOAL & OBJECTIVES
       --------------------------------------------------------- */
    .goal-box-card {
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.04) 0%, rgba(255, 222, 27, 0.07) 100%);
        border: 2px solid var(--cca-border-gold);
        border-radius: 24px;
        padding: 45px 35px;
        box-shadow: var(--cca-card-shadow);
        margin-bottom: 40px;
        text-align: center;
    }

    .goal-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 14px;
        background: rgba(184, 146, 46, 0.15);
        color: var(--cca-gold-dark);
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 16px;
    }

    .goal-statement {
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(1.2rem, 2vw, 1.55rem);
        font-weight: 800;
        color: var(--cca-navy-dark);
        line-height: 1.45;
        max-width: 840px;
        margin: 0 auto;
    }

    .objectives-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }

    .obj-item-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 16px;
        padding: 24px 20px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease;
    }

    .obj-item-card:hover {
        transform: translateY(-4px);
    }

    .obj-item-card h5 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1rem;
        font-weight: 800;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .obj-item-card h5 i {
        color: var(--cca-gold-dark);
    }

    .obj-item-card p {
        color: #64748b;
        font-size: 0.86rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 11: CALL TO ACTION
       --------------------------------------------------------- */
    .about-cta-section {
        background: linear-gradient(135deg, var(--cca-navy) 0%, var(--cca-navy-dark) 100%);
        padding: 75px 0;
        color: #ffffff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .about-cta-section::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, var(--cca-gold), var(--cca-red), var(--cca-gold));
    }

    .about-cta-content {
        max-width: 760px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }

    .about-cta-content h2 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(2rem, 3.5vw, 2.7rem);
        font-weight: 800;
        margin: 0 0 16px;
    }

    .about-cta-content p {
        color: #e2e8f0;
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 0 32px;
    }

    .about-cta-actions {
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
       RESPONSIVENESS
       --------------------------------------------------------- */
    @media (max-width: 1200px) {
        .values-8-grid,
        .different-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .objectives-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 992px) {
        .page-hero {
            min-height: auto;
            padding-top: 85px;
            display: flex;
            align-items: center;
            position: relative;
        }

        .hero-collage {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            background-image:
                linear-gradient(180deg, rgba(255,255,255,0.92) 0%, rgba(255,255,255,0.85) 45%, rgba(255,255,255,0.94) 100%),
                url('{{ asset('images/hero-bg.png') }}');
            background-size: cover;
            background-position: center;
            z-index: 0;
        }

        .hero-content-page {
            position: relative;
            z-index: 5;
            max-width: 100%;
            padding: 30px 18px 60px;
        }

        .hero-badge-outer {
            margin-bottom: 16px;
        }

        .hero-badge-pill {
            font-size: 0.74rem;
            padding: 5px 14px;
            gap: 6px;
        }

        .hero-wave {
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            display: block !important;
        }

        .hero-wave-yellow { height: 75px !important; }
        .hero-wave-red { height: 58px !important; }
        .hero-wave-blue { height: 42px !important; }

        .who-we-are-layout,
        .history-timeline-grid,
        .vision-mission-grid,
        .seal-layout {
            grid-template-columns: 1fr;
            gap: 40px;
        }

        .history-gallery {
            position: relative;
            top: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .philosophy-pillars-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 640px) {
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

        .section-heading {
            font-size: 1.65rem;
        }

        .dimensions-quad-grid,
        .history-gallery,
        .values-8-grid,
        .different-grid,
        .philosophy-pillars-grid,
        .objectives-grid {
            grid-template-columns: 1fr;
        }

        .timeline-stream {
            padding-left: 28px;
        }

        .timeline-node-marker {
            left: -28px;
            width: 20px;
            height: 20px;
        }

        .about-cta-actions {
            flex-direction: column;
            width: 100%;
        }

        .cta-btn-gold,
        .cta-btn-outline {
            width: 100%;
            justify-content: center;
        }

        .goal-box-card {
            padding: 30px 20px;
        }

        .vm-card {
            padding: 28px 20px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        *, ::before, ::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }
</style>

<div class="about-page-wrapper">
    {{-- =========================================================
       SECTION 1: HERO
       ========================================================= --}}
    <section class="page-hero" id="hero">
        <div class="hero-collage"></div>
        <div class="hero-wave hero-wave-yellow"></div>
        <div class="hero-wave hero-wave-red"></div>
        <div class="hero-wave hero-wave-blue"></div>

        <div class="container">
            <div class="hero-content-page">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a>
                    <span class="separator">/</span>
                    <span class="current">About Us</span>
                </nav>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span data-cms-key="about.hero_badge">{{ $cms['about.hero_badge'] ?? 'Official School Profile' }}</span>
                        </div>
                    </div>
                </div>
                <h1 data-cms-key="about.hero_title">{{ $cms['about.hero_title'] ?? 'Christ Centered Academy of Lipa City Inc.' }}</h1>
                <div class="hero-tagline-quote" data-cms-key="about.tagline">
                    &ldquo;{{ $cms['about.tagline'] ?? 'We love what we do, and we do what we love.' }}&rdquo;
                </div>
                <p data-cms-key="about.hero_desc">
                    {{ $cms['about.hero_desc'] ?? 'As our SEC-registered name implies, Christ is acknowledged as the center of everything that was, that is, and that will be. It is the ultimate goal of CCALCI to bring honor and glory first and foremost to Jesus Christ, our Lord and Savior, for whom the academy has been named.' }}
                </p>
                <div>
                    <a href="#who-we-are" class="hero-scroll-btn">
                        <span>Learn More About Us</span>
                        <i data-lucide="arrow-down" style="width: 15px; height: 15px;"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 2: WHO WE ARE
       ========================================================= --}}
    <section class="section-spacing" id="who-we-are">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow" data-cms-key="about.who_eyebrow">{{ $cms['about.who_eyebrow'] ?? 'Institutional Identity' }}</span>
                <h2 class="section-heading" data-cms-key="about.who_title">{{ $cms['about.who_title'] ?? 'Who We Are' }}</h2>
                <p class="section-subheading" data-cms-key="about.who_subheading">{{ $cms['about.who_subheading'] ?? 'Dedicated to the holistic nurturing of young minds, hearts, and lives under the guidance of Godly truth.' }}</p>
            </div>

            <div class="who-we-are-layout">
                {{-- Left: Description --}}
                <div class="who-content-box">
                    <h3 data-cms-key="about.who_heading">{{ $cms['about.who_heading'] ?? 'Nurturing the Whole Child for God’s Glory' }}</h3>
                    <p>
                        <strong>Christ Centered Academy of Lipa City Inc. (CCALCI)</strong> is a private Christian educational institution established to provide a loving, faith-infused academic environment. Pupils of CCALCI are affectionately known as <strong>CCAians</strong>.
                    </p>
                    <p>
                        We firmly believe that education extends far beyond textbooks. Our purpose is the comprehensive development of each student—academically, physically, socially, emotionally, and spiritually—guided by the timeless blueprint of Luke 2:52.
                    </p>
                    <div class="who-badge-callout">
                        <i data-lucide="quote" style="width: 18px; height: 18px; color: var(--cca-gold-dark); margin-right: 6px; vertical-align: middle;"></i>
                        <strong>Our Battle Cry for Excellence:</strong> <span data-cms-key="about.battle_cry">{{ $cms['about.battle_cry'] ?? 'Giving our best in what we do because we enjoy what we are doing for the glory of our Lord Jesus Christ.' }}</span>
                    </div>
                </div>

                {{-- Right: 4 Dimensions Grid (Luke 2:52) --}}
                <div class="dimensions-quad-grid">
                    <div class="dimension-card dim-wisdom">
                        <div class="dimension-icon-wrap">
                            <i data-lucide="book-open" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Wisdom</h4>
                        <p data-cms-key="about.dim_wisdom_desc">{{ $cms['about.dim_wisdom_desc'] ?? 'Academic & intellectual development; gaining Godly wisdom in studies and decision-making through God’s Word.' }}</p>
                    </div>

                    <div class="dimension-card dim-stature">
                        <div class="dimension-icon-wrap">
                            <i data-lucide="activity" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Stature</h4>
                        <p data-cms-key="about.dim_stature_desc">{{ $cms['about.dim_stature_desc'] ?? 'Physical fitness, health, nutrition, motor skills, and appreciating the value of family responsibilities and work.' }}</p>
                    </div>

                    <div class="dimension-card dim-god">
                        <div class="dimension-icon-wrap">
                            <i data-lucide="heart-handshake" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Favor with God</h4>
                        <p data-cms-key="about.dim_god_desc">{{ $cms['about.dim_god_desc'] ?? 'Spiritual growth and personal relationship with God, recognizing His power, love, and sovereignty in all creation.' }}</p>
                    </div>

                    <div class="dimension-card dim-men">
                        <div class="dimension-icon-wrap">
                            <i data-lucide="users" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Favor with Men</h4>
                        <p data-cms-key="about.dim_men_desc">{{ $cms['about.dim_men_desc'] ?? 'Social adjustment, emotional balance, good manners, citizenship, and sustaining healthy community relationships.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 3: OUR STORY (TIMELINE)
       ========================================================= --}}
    <section class="section-spacing-alt" id="our-story">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">A Living Testament of God&rsquo;s Faithfulness</span>
                <h2 class="section-heading">Our Story</h2>
                <p class="section-subheading">&ldquo;All things were made by Him; and without Him was not anything made that was made.&rdquo; — John 1:3</p>
            </div>

            <div class="history-timeline-grid">
                {{-- Left: Milestone Timeline --}}
                <div class="timeline-stream">
                    {{-- 2003 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Humble Beginnings as Evangel Tutorial Center</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2003</span>
                        </div>
                        <p class="timeline-desc">
                            Seeing a need for Christ-centered preschool education, <strong>Rev. Nelson Cerezo and his wife, Beth</strong>, started a tutorial center using the facility and premises of the <strong>Evangel Baptist Church of Lipa (EBCL)</strong>. Known then as Evangel Tutorial Center, it offered preschool education for free as an outreach ministry.
                        </p>
                    </div>

                    {{-- 2005–2012 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Faithful Growth &amp; Ministry Service</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2005 &ndash; 2012</span>
                        </div>
                        <p class="timeline-desc">
                            Mrs. Ma. Venus P. Alejandro joined as a volunteer preparatory teacher. When the Cerezos heeded God&rsquo;s calling to a new ministry, <strong>Tr. Venus became God&rsquo;s channel of blessing to nearly 250 pupils</strong> who finished their preschool education from 2005 to 2012, ably supported by EBCL leadership under <strong>Pastor Alexander F. Katigbak</strong>, <strong>Pastor Norman N. Nacita</strong>, and dedicated church volunteers.
                        </p>
                    </div>

                    {{-- 2012–2013 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Reconstitution &amp; SEC Registration</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2012 &ndash; 2013</span>
                        </div>
                        <p class="timeline-desc">
                            To meet the government-decreed K to 12 Curriculum, EBCL initiated permit processing through DepEd (initially carried out by Pastor Elie Casipe). Evangel Tutorial Center was phased out and officially established as <strong>Christ Centered Academy of Lipa City Inc. (CCALCI)</strong> with Securities and Exchange Commission approval. Tr. Michelle Nacita handled the first batch of eight Kindergarten 1 pupils, while Mr. Philemon and Tr. Venus Alejandro carried forward the DepEd permit processing.
                        </p>
                    </div>

                    {{-- May 2013 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">First DepEd Permit to Operate</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> May 2013</span>
                        </div>
                        <p class="timeline-desc">
                            DepEd granted CCALCI its official permit to operate under the K to 12 curriculum, offering Kindergarten (K1) and Preparatory (K2). In its second year, with Tr. Ma. Venus P. Alejandro as Teacher and School Head, there were seven K2 pupils and six K1 pupils.
                        </p>
                    </div>

                    {{-- 2013–2014 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Grade 1 Permit &amp; Full Authority Bestowed</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2013 &ndash; 2014</span>
                        </div>
                        <p class="timeline-desc">
                            With technical help from Ms. Jovi An U. Garcia, CCALCI processed the permit application for Grade 1. In December 2013, DepEd granted the permit. During this school year, EBCL, through Pastor Nacita and church officers, bestowed full authority to Mr. Philemon and Mrs. Venus Alejandro to operate CCALCI.
                        </p>
                    </div>

                    {{-- 2014–2015 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Foundations of CCA&rsquo;s Own Campus Building</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2014 &ndash; 2015</span>
                        </div>
                        <p class="timeline-desc">
                            On March 12, 2014, foundations were laid for CCA&rsquo;s first six-room building on an approximately 500 square meter lot in <strong>Purok 1, Inosluban, Lipa City</strong>. Through God&rsquo;s financial provision and the generosity of <strong>Mr. Filemon D. Alejandro (&ldquo;Daddy Alejandro&rdquo;)</strong>, the one-storey building opened in time for SY 2014–2015 with eight K1 pupils (under Tr. Czshevinah Hae P. Alejandro), and seven K2 and six Grade 1 pupils (under Tr. Venus Alejandro).
                        </p>
                    </div>

                    {{-- 2017 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">DepEd Recognition &amp; Grades 1&ndash;6 Operation</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> June 30, 2017</span>
                        </div>
                        <p class="timeline-desc">
                            On June 30, 2017, DepEd granted CCALCI Government Recognition for its Kindergarten Course and permit to operate Grades 1–6. By SY 2017–2018, CCALCI had a growing population of 80 pupils.
                        </p>
                    </div>

                    {{-- 2018–2019 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Second-Storey Building Expansion</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2018 &ndash; 2019</span>
                        </div>
                        <p class="timeline-desc">
                            An additional nine rooms were constructed, transforming the school into a two-storey building as enrollment reached 116 pupils.
                        </p>
                    </div>

                    {{-- 2019–2020 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Inaugural Grade 6 Commencement Exercises</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2019 &ndash; 2020</span>
                        </div>
                        <p class="timeline-desc">
                            A banner milestone year as CCA celebrated its very first batch of Grade 6 graduates in its first-ever Commencement Exercises.
                        </p>
                    </div>

                    {{-- 2020 onward --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Resilience Through Taal &amp; Pandemic</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2020 Onward</span>
                        </div>
                        <p class="timeline-desc">
                            Faced with the Taal Volcanic eruption and COVID-19 pandemic, CCALCI swiftly adapted with online learning (serving 46 then 53 pupils). While many private schools ceased operations, CCA persevered and stayed on track by the grace of God.
                        </p>
                    </div>

                    {{-- 2022–2023 --}}
                    <div class="timeline-card">
                        <div class="timeline-node-marker"></div>
                        <div class="timeline-header">
                            <h3 class="timeline-title">Annex Canteen &amp; Elementary Recognition</h3>
                            <span class="timeline-year-pill"><i data-lucide="calendar" style="width: 12px; height: 12px;"></i> 2022 &ndash; 2023</span>
                        </div>
                        <p class="timeline-desc">
                            God blessed CCA with 88 pupils, the completion and opening of the annex building for the school canteen, and the recommendation for approval for Recognition of its Elementary Course (Grades 1–6) from DepEd.
                        </p>
                    </div>
                </div>

                {{-- Right: Photo Showcase & Faith Quote --}}
                <div class="history-gallery">
                    <div class="history-img-box">
                        <img src="{{ asset('images/about_history_1.png') }}" alt="Interactive &amp; Values-Driven Learning activity and performance at Christ Centered Academy Lipa City">
                        <div class="history-img-caption">
                            <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                            <span>Interactive &amp; Values-Driven Classroom Learning</span>
                        </div>
                    </div>

                    <div class="history-img-box">
                        <img src="{{ asset('images/about_history_2.png') }}" alt="CCA pupils and faculty at the Recognition Ceremony celebrating academic milestones at Christ Centered Academy">
                        <div class="history-img-caption">
                            <i data-lucide="award" style="width: 18px; height: 18px;"></i>
                            <span>Nurturing Young Minds toward Academic Milestones</span>
                        </div>
                    </div>

                    <div class="history-faith-quote">
                        <p>&ldquo;God&rsquo;s work done in God&rsquo;s ways will never lack God&rsquo;s supply.&rdquo;</p>
                        <span>&mdash; Hudson Taylor, Missionary to China</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 4: CHRIST AT THE CENTER (INSTITUTIONAL VERSE)
       ========================================================= --}}
    <section class="christ-center-section" id="christ-at-the-center">
        <div class="container">
            <div class="christ-center-box">
                <div class="verse-cross-icon">
                    <i data-lucide="cross" style="width: 28px; height: 28px;"></i>
                </div>
                <span class="section-eyebrow" style="color: var(--cca-gold); margin-bottom: 12px;">The Institutional Verse</span>
                <h2 class="section-heading" style="color: #ffffff; margin-bottom: 24px;">Christ at the Center</h2>
                <blockquote>
                    &ldquo;<span data-cms-key="about.verse_text">{{ $cms['about.verse_text'] ?? 'And Jesus grew in wisdom and stature, and in favor with God and men.' }}</span>&rdquo;
                </blockquote>
                <cite data-cms-key="about.verse_ref">&mdash; {{ $cms['about.verse_ref'] ?? 'Luke 2:52' }} &mdash;</cite>
                <p class="christ-center-desc" data-cms-key="about.verse_desc">
                    {{ $cms['about.verse_desc'] ?? 'This verse is the heart of CCALCI’s vision for well-rounded individuals who, like Jesus Christ, will grow up with Godly wisdom both in academics and in making decisions, are physically healthy, have a wonderful relationship with their Creator, and are emotionally balanced with the character to sustain healthy relationships with their family, school, and community members.' }}
                </p>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 5: OUR VISION & MISSION
       ========================================================= --}}
    <section class="section-spacing" id="vision-mission">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Our Guiding Blueprint</span>
                <h2 class="section-heading">Our Vision &amp; Mission</h2>
                <p class="section-subheading">The foundational commitments that inspire our leadership, faculty, and educational standards.</p>
            </div>

            <div class="vision-mission-grid">
                {{-- Vision --}}
                <div class="vm-card vision">
                    <div class="vm-badge-icon">
                        <i data-lucide="eye" style="width: 28px; height: 28px;"></i>
                    </div>
                    <h3>Our Vision</h3>
                    <p data-cms-key="about.vision">
                        {{ $cms['about.vision'] ?? 'We, at Christ Centered Academy of Lipa City Inc., aspire to transform the lives of our children, who, like Christ, will have the wisdom to deal with situations and higher learnings; be physically fit to do their work at home, in school, and in the community; be socially adjusted with others; and are God-fearing.' }}
                    </p>
                </div>

                {{-- Mission --}}
                <div class="vm-card mission">
                    <div class="vm-badge-icon">
                        <i data-lucide="target" style="width: 28px; height: 28px;"></i>
                    </div>
                    <h3>Our Mission</h3>
                    <p data-cms-key="about.mission">
                        {{ $cms['about.mission'] ?? 'To create a loving environment where each individual will develop his/her full potential as a person and thus, be inspired to do all things for God\'s glory.' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 6: OUR CORE VALUES (8-CARD GRID)
       ========================================================= --}}
    <section class="section-spacing-alt" id="core-values">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Ideals of the CCALCI Family</span>
                <h2 class="section-heading">Our Core Values</h2>
                <p class="section-subheading">As members of the CCALCI family, these eight ideals guide our character, conduct, and relationships.</p>
            </div>

            <div class="values-8-grid">
                {{-- 1. Excellence --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="award" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Excellence</h4>
                    </div>
                    <p data-cms-key="about.val_excellence_desc">{{ $cms['about.val_excellence_desc'] ?? 'Let us always do our best for God’s glory, be it in character, academics, in extra-curricular activities, or even in keeping ourselves and our surroundings clean.' }}</p>
                </div>

                {{-- 2. Love --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="heart" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Love</h4>
                    </div>
                    <p data-cms-key="about.val_love_desc">{{ $cms['about.val_love_desc'] ?? 'Love is the greatest gift that we can offer to each other so we can accept one another just the way God has made each of us. It is best shown through sharing ourselves to others through our time, talents, and resources.' }}</p>
                </div>

                {{-- 3. Respect --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="shield" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Respect</h4>
                    </div>
                    <p data-cms-key="about.val_respect_desc">{{ $cms['about.val_respect_desc'] ?? 'Respect is an offshoot of love. We show respect by not talking behind another person, turning off our cellphones when someone speaks, not letting other people wait for us, and listening to another person’s opinion.' }}</p>
                </div>

                {{-- 4. Integrity --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="check-circle" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Integrity</h4>
                    </div>
                    <p data-cms-key="about.val_integrity_desc">{{ $cms['about.val_integrity_desc'] ?? 'We finish what we have started. We fulfill promises we have made. We stay focused on our goal and don’t change course halfway. We commit to do what is right in God’s eyes.' }}</p>
                </div>

                {{-- 5. Teamwork --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="users" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Teamwork</h4>
                    </div>
                    <p data-cms-key="about.val_teamwork_desc">{{ $cms['about.val_teamwork_desc'] ?? 'Let us do things together right. TEAM stands for: Together Everyone Achieves More. Educating kids is not for teachers only; it is also a parent’s responsibility.' }}</p>
                </div>

                {{-- 6. Faith --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="cross" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Faith</h4>
                    </div>
                    <p data-cms-key="about.val_faith_desc">{{ $cms['about.val_faith_desc'] ?? 'When we believe in our hearts that by God’s grace we can do something, no matter how difficult or impossible, we will be able to accomplish things together for His glory.' }}</p>
                </div>

                {{-- 7. Joyfulness --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="smile" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Joyfulness</h4>
                    </div>
                    <p data-cms-key="about.val_joyfulness_desc">{{ $cms['about.val_joyfulness_desc'] ?? 'A smile goes a long way to brighten a person’s day. At CCALCI let us radiate a spirit of joy in everything we do by giving our best smiles to one another.' }}</p>
                </div>

                {{-- 8. Patriotism --}}
                <div class="value-card">
                    <div class="value-card-header">
                        <div class="value-icon-circle">
                            <i data-lucide="flag" style="width: 20px; height: 20px;"></i>
                        </div>
                        <h4>Patriotism</h4>
                    </div>
                    <p data-cms-key="about.val_patriotism_desc">{{ $cms['about.val_patriotism_desc'] ?? 'The Philippines is God’s gift to us. Let us zealously show our love for our country by working in solidarity with our government and safeguarding our freedom at all times.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 7: WHAT MAKES CCA DIFFERENT?
       ========================================================= --}}
    <section class="section-spacing" id="why-cca">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Our Distinctive Calling</span>
                <h2 class="section-heading">What Makes CCA Different?</h2>
                <p class="section-subheading">A Christian learning community deeply committed to Christ, character, and affordable academic quality.</p>
            </div>

            <div class="different-grid">
                <div class="different-card">
                    <div class="diff-icon-box blue">
                        <i data-lucide="cross" style="width: 26px; height: 26px;"></i>
                    </div>
                    <h4 data-cms-key="about.diff_1_title">{{ $cms['about.diff_1_title'] ?? 'Christ-Centered Education' }}</h4>
                    <p data-cms-key="about.diff_1_desc">{{ $cms['about.diff_1_desc'] ?? 'CCA places Christ at the center of its educational purpose, acknowledging Him as the center of everything that was, is, and will be, to bring Him supreme honor and glory.' }}</p>
                </div>

                <div class="different-card">
                    <div class="diff-icon-box gold">
                        <i data-lucide="compass" style="width: 26px; height: 26px;"></i>
                    </div>
                    <h4 data-cms-key="about.diff_2_title">{{ $cms['about.diff_2_title'] ?? 'Whole-Child Development' }}</h4>
                    <p data-cms-key="about.diff_2_desc">{{ $cms['about.diff_2_desc'] ?? 'Rooted in Luke 2:52, CCA seeks to develop students in wisdom, stature, relationship with God, and relationship with others across academic, physical, social, emotional, and spiritual growth.' }}</p>
                </div>

                <div class="different-card">
                    <div class="diff-icon-box navy-alt">
                        <i data-lucide="shield-check" style="width: 26px; height: 26px;"></i>
                    </div>
                    <h4 data-cms-key="about.diff_3_title">{{ $cms['about.diff_3_title'] ?? 'Quality Yet Affordable Education' }}</h4>
                    <p data-cms-key="about.diff_3_desc">{{ $cms['about.diff_3_desc'] ?? 'Reflecting the handbook’s stated goal of providing quality yet affordable Christ-centered education for families in Lipa City from Kindergarten to Grade Six.' }}</p>
                </div>

                <div class="different-card">
                    <div class="diff-icon-box red">
                        <i data-lucide="heart-handshake" style="width: 26px; height: 26px;"></i>
                    </div>
                    <h4 data-cms-key="about.diff_4_title">{{ $cms['about.diff_4_title'] ?? 'Character & Service' }}</h4>
                    <p data-cms-key="about.diff_4_desc">{{ $cms['about.diff_4_desc'] ?? 'Promoting genuine character development through love tempered with discipline, teaching personal responsibility, and using one’s God-given abilities for the benefit of others.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 8: EDUCATIONAL PHILOSOPHY & LEARNING PILLARS
       ========================================================= --}}
    <section class="section-spacing-alt" id="philosophy">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Academic Foundation</span>
                <h2 class="section-heading">Educational Philosophy &amp; Approach</h2>
                <p class="section-subheading">How CCA approaches the learning journey through DepEd alignment, Christian modeling, and balanced skill mastery.</p>
            </div>

            <div class="philosophy-pillars-grid">
                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="graduation-cap" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_1_title">{{ $cms['about.pillar_1_title'] ?? 'DepEd K–12 Curriculum' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_1_desc">{{ $cms['about.pillar_1_desc'] ?? 'CCALCI adopts the Department of Education required K–12 Basic Education Curriculum using a standard- and competency-based grading system to ensure rigorous preparation.' }}</p>
                </div>

                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="book-heart" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_2_title">{{ $cms['about.pillar_2_title'] ?? 'Bible-Based Living Curriculum' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_2_desc">{{ $cms['about.pillar_2_desc'] ?? 'We integrate Bible-laden values across all learning areas, actively modeled by our teachers—the living curriculum in the classroom who reflect consistent Christian lives.' }}</p>
                </div>

                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="message-square" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_3_title">{{ $cms['about.pillar_3_title'] ?? 'Reading & Oral Communication' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_3_desc">{{ $cms['about.pillar_3_desc'] ?? 'We include a dedicated Reading and Oral Communication Skills program to cultivate confident self-expression, public articulation, and reading comprehension.' }}</p>
                </div>

                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="flask-conical" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_4_title">{{ $cms['about.pillar_4_title'] ?? 'Scientific & Math Inquiry' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_4_desc">{{ $cms['about.pillar_4_desc'] ?? 'Training students in analytical thinking, scientific observation, classification, experimentation, and mathematical speed and accuracy to solve everyday problems.' }}</p>
                </div>

                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="salad" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_5_title">{{ $cms['about.pillar_5_title'] ?? 'Physical Fitness & Nutrition' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_5_desc">{{ $cms['about.pillar_5_desc'] ?? 'Addressing nutritional needs through daily canteen nourishment, physical activities, and mandatory veggie meals during Health Break to develop lifelong healthy habits.' }}</p>
                </div>

                <div class="pillar-box">
                    <div class="pillar-box-top">
                        <div class="pillar-icon-circle">
                            <i data-lucide="cpu" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 data-cms-key="about.pillar_6_title">{{ $cms['about.pillar_6_title'] ?? 'Technology & Robotics' }}</h4>
                    </div>
                    <p data-cms-key="about.pillar_6_desc">{{ $cms['about.pillar_6_desc'] ?? 'Engaging pupils in worthy technology-related programs in computer and robotics to equip them with practical digital literacy to better their lives and the lives of others.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 9: THE CCA SEAL & SYMBOLISM
       ========================================================= --}}
    <section class="section-spacing" id="the-seal">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Institutional Symbolism</span>
                <h2 class="section-heading">The Official CCA Seal</h2>
                <p class="section-subheading">Every element, flame, and symbol embedded within our official seal conveys a profound spiritual and educational truth.</p>
            </div>

            <div class="seal-layout">
                {{-- Left: Seal Graphic Card --}}
                <div class="seal-visual-card">
                    <img src="{{ asset('images/logo1.png') }}" alt="Official Seal of Christ Centered Academy of Lipa City Inc.">
                    <h4>Christ Centered Academy</h4>
                    <span>of Lipa City Inc. &bull; Est. 2003</span>
                </div>

                {{-- Right: Exact Handbook Symbolism Breakdown --}}
                <div class="seal-symbols-grid">
                    {{-- The Cross --}}
                    <div class="symbol-card">
                        <div class="symbol-icon-wrap navy">
                            <i data-lucide="cross" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="symbol-body">
                            <h4>The Cross</h4>
                            <p>The cross symbolizes the person of Jesus Christ for whom the academy has been named. It is a loving and constant reminder that the institution&rsquo;s very reason for existence is to bring glory and honor to Him.</p>
                        </div>
                    </div>

                    {{-- The Red Flame --}}
                    <div class="symbol-card">
                        <div class="symbol-icon-wrap red">
                            <i data-lucide="flame" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="symbol-body">
                            <h4>The Red Flame</h4>
                            <p>Represents CCALCI&rsquo;s desire to create a loving environment where each individual will develop his/her full potential as a person. The red color is the symbol of God&rsquo;s love for us when He sent His only begotten Son, Jesus Christ, who willingly gave His life for us that we may have eternal life.</p>
                        </div>
                    </div>

                    {{-- The Yellow Flame --}}
                    <div class="symbol-card">
                        <div class="symbol-icon-wrap yellow">
                            <i data-lucide="flame" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="symbol-body">
                            <h4>The Yellow Flame</h4>
                            <p>Indicates the energy or the God-given potential that every individual in CCALCI has, from the administration, faculty, staff, and student body up to the parents and other stakeholders in our community.</p>
                        </div>
                    </div>

                    {{-- The Orange Flame --}}
                    <div class="symbol-card">
                        <div class="symbol-icon-wrap orange">
                            <i data-lucide="trending-up" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="symbol-body">
                            <h4>The Orange Flame</h4>
                            <p>Symbolizes the upward direction that CCALCI aims to go: to produce pupils or graduates who are the best in academics, in character, and in service. All these are for God&rsquo;s glory.</p>
                        </div>
                    </div>

                    {{-- The Bible --}}
                    <div class="symbol-card">
                        <div class="symbol-icon-wrap gold">
                            <i data-lucide="book-open" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="symbol-body">
                            <h4>The Bible</h4>
                            <p>Proverbs 1:7 emphasizes, &ldquo;The FEAR of the LORD is the beginning of KNOWLEDGE.&rdquo; CCALCI humbly acknowledges that God is the Supreme Source of knowledge and that the Bible is God&rsquo;s blueprint for every person to follow (Joshua 1:9).</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 10: OUR GOAL & OBJECTIVES
       ========================================================= --}}
    <section class="section-spacing-alt" id="our-goal">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Direction &amp; Objectives</span>
                <h2 class="section-heading">Our Goal</h2>
                <p class="section-subheading">Our steadfast commitment to Christian educational excellence in Lipa City.</p>
            </div>

            <div class="goal-box-card">
                <div class="goal-badge">
                    <i data-lucide="target" style="width: 14px; height: 14px;"></i>
                    <span>Institutional Goal</span>
                </div>
                <div class="goal-statement" data-cms-key="about.goal">
                    &ldquo;{{ $cms['about.goal'] ?? 'We aim to be one of the leading educational institutions here in Lipa City that offers quality yet affordable Christ-centered education specifically from Kindergarten to Grade Six.' }}&rdquo;
                </div>
            </div>

            <div class="objectives-grid">
                <div class="obj-item-card">
                    <h5><i data-lucide="check" style="width: 16px; height: 16px;"></i> Grow in Wisdom</h5>
                    <p data-cms-key="about.obj_wisdom_desc">{{ $cms['about.obj_wisdom_desc'] ?? 'Instilling the truth that the fear of the Lord is the beginning of wisdom, gained first and foremost through reading the Bible.' }}</p>
                </div>

                <div class="obj-item-card">
                    <h5><i data-lucide="check" style="width: 16px; height: 16px;"></i> Grow in Stature</h5>
                    <p data-cms-key="about.obj_stature_desc">{{ $cms['about.obj_stature_desc'] ?? 'Providing activities to grow healthy, strong, and physically fit to help with household chores and appreciate family and work.' }}</p>
                </div>

                <div class="obj-item-card">
                    <h5><i data-lucide="check" style="width: 16px; height: 16px;"></i> In Favor with God</h5>
                    <p data-cms-key="about.obj_god_desc">{{ $cms['about.obj_god_desc'] ?? 'Guiding pupils to appreciate God’s power in all His creations and connect every lesson learned to a magnificent God to thank.' }}</p>
                </div>

                <div class="obj-item-card">
                    <h5><i data-lucide="check" style="width: 16px; height: 16px;"></i> Favor Among Men</h5>
                    <p data-cms-key="about.obj_men_desc">{{ $cms['about.obj_men_desc'] ?? 'Training pupils to think analytically on what actions to do and words to say so they gain favor with elders, friends, and society.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 11: CALL TO ACTION
       ========================================================= --}}
    <section class="about-cta-section" id="cta">
        <div class="container">
            <div class="about-cta-content">
                <h2 data-cms-key="about.cta_title">{{ $cms['about.cta_title'] ?? 'Discover the CCA Difference' }}</h2>
                <p data-cms-key="about.cta_body">
                    {{ $cms['about.cta_body'] ?? 'Join our nurturing Christian academic family. Discover our comprehensive curriculum from Kindergarten and Grades 1 to 6.' }}
                </p>
                <div class="about-cta-actions">
                    <a href="{{ route('programs') }}" class="cta-btn-gold">
                        <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                        <span>Explore Academics</span>
                    </a>
                    <a href="{{ route('admissions') }}" class="cta-btn-outline">
                        <i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i>
                        <span>Admissions &amp; Enrollment</span>
                    </a>
                    <a href="{{ route('contact') }}" class="cta-btn-outline">
                        <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
                        <span>Contact Us</span>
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
        ['id' => 'who-we-are', 'label' => 'Who We Are', 'icon' => 'users', 'color' => 'icon-navy'],
        ['id' => 'our-story', 'label' => 'Our Story', 'icon' => 'milestone', 'color' => 'icon-red'],
        ['id' => 'vision-mission', 'label' => 'Vision & Mission', 'icon' => 'target', 'color' => 'icon-yellow'],
        ['id' => 'core-values', 'label' => 'Core Values', 'icon' => 'award', 'color' => 'icon-navy'],
        ['id' => 'the-seal', 'label' => 'CCA Seal', 'icon' => 'shield', 'color' => 'icon-red'],
    ]
])
@endsection
