
@extends('layouts.app')

@section('title', 'Academics | Christ Centered Academy of Lipa City, Inc.')
@section('meta_description', 'Discover academic programs from Kindergarten to Grades 1–6 at Christ Centered Academy of Lipa City Inc. DepEd K-12 aligned curriculum, Bible-based learning, and whole-child development.')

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
            'name' => 'Academics & Programs',
            'item' => route('programs'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       ACADEMICS — CCA OFFICIAL BRAND DESIGN SYSTEM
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

    .academics-page-wrapper {
        background-color: #ffffff;
        color: #334155;
        overflow-x: hidden;
    }

    /* ---------------------------------------------------------
       1. HERO SECTION
       --------------------------------------------------------- */
    .page-hero {
        min-height: 500px;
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
       GLOBAL SECTION UTILITIES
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
        max-width: 740px;
        margin: 16px auto 0;
        color: #64748b;
        font-size: 1.02rem;
        line-height: 1.65;
    }

    /* ---------------------------------------------------------
       SECTION 2: OUR ACADEMIC PROGRAMS (3 MAJOR CARDS)
       --------------------------------------------------------- */
    .programs-tri-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1.25fr;
        gap: 30px;
        align-items: stretch;
    }

    .program-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 22px;
        padding: 36px 28px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .program-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
    }

    .program-card.kindergarten::before { background: linear-gradient(90deg, var(--cca-navy), #3b82f6); }
    .program-card.primary::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }
    .program-card.elementary::before { background: linear-gradient(90deg, var(--cca-red), #f97316); }

    .program-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--cca-card-hover);
    }

    .program-icon-badge {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }

    .kindergarten .program-icon-badge { background: #eff6ff; color: var(--cca-navy); border: 1px solid #bfdbfe; }
    .primary .program-icon-badge { background: #fefce8; color: var(--cca-gold-dark); border: 1px solid #fef08a; }
    .elementary .program-icon-badge { background: #fef2f2; color: var(--cca-red); border: 1px solid #fecaca; }

    .program-tag {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--cca-gold-dark);
        margin-bottom: 4px;
        display: block;
    }

    .program-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.55rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .program-subtitle {
        color: #64748b;
        font-size: 0.92rem;
        font-weight: 700;
        margin-bottom: 16px;
    }

    .program-card p {
        color: #475569;
        font-size: 0.94rem;
        line-height: 1.65;
        margin-bottom: 20px;
    }

    .program-features-list {
        list-style: none;
        padding: 0;
        margin: 0 0 24px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: auto;
    }

    .program-features-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.88rem;
        color: #334155;
        line-height: 1.45;
    }

    .program-features-list li i {
        color: var(--cca-navy);
        flex-shrink: 0;
        margin-top: 3px;
    }

    .primary .program-features-list li i { color: var(--cca-gold-dark); }
    .elementary .program-features-list li i { color: var(--cca-red); }

    /* ---------------------------------------------------------
       SECTION 3: WHAT WILL YOUR CHILD LEARN? (8 CARDS)
       --------------------------------------------------------- */
    .learning-areas-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }

    .learning-area-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 28px 22px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .learning-area-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: var(--cca-gold-dark);
    }

    .la-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.2s ease, color 0.2s ease;
    }

    .la-icon-box.navy { background: #eff6ff; color: var(--cca-navy); }
    .la-icon-box.gold { background: #fefce8; color: var(--cca-gold-dark); }
    .la-icon-box.red { background: #fef2f2; color: var(--cca-red); }
    .la-icon-box.purple { background: #eff6ff; color: var(--cca-navy); }
    .la-icon-box.teal { background: #fefce8; color: var(--cca-gold-dark); }
    .la-icon-box.indigo { background: #eff6ff; color: var(--cca-navy); }
    .la-icon-box.orange { background: #fef2f2; color: var(--cca-red); }

    .learning-area-card:hover .la-icon-box {
        background: var(--cca-navy);
        color: #ffffff;
    }

    .learning-area-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.15rem;
        font-weight: 800;
        margin: 0;
        line-height: 1.3;
    }

    .learning-area-card p {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.6;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 4: CHRIST-CENTERED WHOLE-CHILD DEVELOPMENT
       --------------------------------------------------------- */
    .whole-child-section {
        background: linear-gradient(135deg, var(--cca-navy-dark) 0%, var(--cca-navy-deep) 100%);
        color: #ffffff;
        padding: 85px 0;
        position: relative;
        overflow: hidden;
    }

    .whole-child-section::before {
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

    .whole-child-section::after {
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

    .whole-child-header {
        text-align: center;
        max-width: 820px;
        margin: 0 auto 50px;
        position: relative;
        z-index: 2;
    }

    .whole-child-header blockquote {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(1.35rem, 2.4vw, 1.95rem);
        font-style: italic;
        line-height: 1.5;
        color: #ffffff;
        margin: 0 0 12px;
    }

    .whole-child-header cite {
        display: block;
        color: var(--cca-gold);
        font-family: 'Outfit', sans-serif;
        font-size: 1rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-style: normal;
        margin-bottom: 16px;
    }

    .whole-child-header p {
        color: #cbd5e1;
        font-size: 1rem;
        line-height: 1.7;
    }

    .pillars-4-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 22px;
        position: relative;
        z-index: 2;
    }

    .wc-pillar-card {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        border-radius: 18px;
        padding: 28px 22px;
        transition: transform 0.25s ease, background 0.25s ease;
    }

    .wc-pillar-card:hover {
        transform: translateY(-5px);
        background: rgba(255, 255, 255, 0.1);
        border-color: var(--cca-gold);
    }

    .wc-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(255, 222, 27, 0.15);
        color: var(--cca-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .wc-pillar-card h4 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.2rem;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .wc-pillar-card p {
        color: #e2e8f0;
        font-size: 0.88rem;
        line-height: 1.6;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 5: LEARNING BEYOND THE CLASSROOM
       --------------------------------------------------------- */
    .cocurricular-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 26px;
    }

    .cocurricular-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 30px 24px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .cocurricular-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .cocurricular-card-top {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
    }

    .cocurricular-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .cocurricular-icon.blue { background: #eff6ff; color: var(--cca-navy); }
    .cocurricular-icon.gold { background: #fefce8; color: var(--cca-gold-dark); }
    .cocurricular-icon.red { background: #fef2f2; color: var(--cca-red); }
    .cocurricular-icon.purple { background: #eff6ff; color: var(--cca-navy); }
    .cocurricular-icon.orange { background: #fef2f2; color: var(--cca-red); }

    .cocurricular-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.15rem;
        font-weight: 800;
        margin: 0;
    }

    .cocurricular-card p {
        color: #64748b;
        font-size: 0.9rem;
        line-height: 1.6;
        margin: 0;
    }

    .cocurricular-banner-why {
        margin-top: 40px;
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.05) 0%, rgba(255, 222, 27, 0.08) 100%);
        border: 1px dashed var(--cca-gold-dark);
        border-radius: 20px;
        padding: 30px;
        text-align: center;
    }

    .cocurricular-banner-why h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.2rem;
        font-weight: 800;
        margin: 0 0 12px;
    }

    .cocurricular-tags-wrap {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
        margin-top: 14px;
    }

    .cocurricular-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 999px;
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
    }

    .cocurricular-tag i {
        color: var(--cca-gold-dark);
    }

    /* ---------------------------------------------------------
       SECTION 6: OUR LEARNING FACILITIES
       --------------------------------------------------------- */
    .facilities-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }

    .facility-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 26px 20px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .facility-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
        border-color: #cbd5e1;
    }

    .facility-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.2s ease, color 0.2s ease;
    }

    .facility-card:hover .facility-icon-wrap {
        background: var(--cca-navy);
        color: #ffffff;
    }

    .facility-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
    }

    .facility-card p {
        color: #64748b;
        font-size: 0.86rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 7: HOW WE ASSESS LEARNING
       --------------------------------------------------------- */
    .assessment-tri-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1.3fr;
        gap: 28px;
    }

    .assessment-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 34px 26px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .assessment-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: var(--cca-navy);
    }

    .assessment-card.elem::before {
        background: linear-gradient(90deg, var(--cca-navy), var(--cca-gold-dark));
    }

    .assessment-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.35rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .assessment-card .assess-tag {
        color: var(--cca-gold-dark);
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 14px;
        display: block;
    }

    .assessment-card p {
        color: #475569;
        font-size: 0.92rem;
        line-height: 1.6;
        margin-bottom: 16px;
    }

    .grading-weight-bars {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }

    .weight-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.86rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
    }

    .weight-pill {
        padding: 3px 10px;
        border-radius: 999px;
        font-weight: 800;
        font-size: 0.8rem;
    }

    .weight-pill.blue { background: #eff6ff; color: var(--cca-navy); border: 1px solid #bfdbfe; }
    .weight-pill.gold { background: #fefce8; color: var(--cca-gold-dark); border: 1px solid #fef08a; }

    /* ---------------------------------------------------------
       SECTION 8: DEVELOPING EXCELLENCE (HONORS & AWARDS)
       --------------------------------------------------------- */
    .honors-quad-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 22px;
    }

    .honor-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 26px 20px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease;
    }

    .honor-card:hover {
        transform: translateY(-4px);
    }

    .honor-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(184, 146, 46, 0.12);
        color: var(--cca-gold-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }

    .honor-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.08rem;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .honor-card p {
        color: #64748b;
        font-size: 0.86rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 9: THE CCA ACADEMIC PATHWAY (STEPPER)
       --------------------------------------------------------- */
    .pathway-stepper-wrap {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        padding: 20px 0;
        gap: 8px;
    }

    .pathway-stepper-wrap::before {
        content: '';
        position: absolute;
        top: 48px;
        left: 30px;
        right: 30px;
        height: 3px;
        background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-navy), var(--cca-red));
        z-index: 0;
    }

    .pathway-step {
        position: relative;
        z-index: 1;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        flex: 1;
    }

    .step-circle {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: #ffffff;
        border: 3px solid var(--cca-navy);
        color: var(--cca-navy-dark);
        font-weight: 800;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
        transition: transform 0.2s ease, background 0.2s ease, color 0.2s ease;
    }

    .pathway-step:hover .step-circle {
        transform: scale(1.1);
        background: var(--cca-navy);
        color: #ffffff;
    }

    .pathway-step.kinder .step-circle { border-color: var(--cca-navy); }
    .pathway-step.grad .step-circle { border-color: var(--cca-red); }

    .step-label {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .pathway-caption {
        text-align: center;
        margin-top: 30px;
        color: #64748b;
        font-size: 0.95rem;
        font-weight: 600;
    }

    /* ---------------------------------------------------------
       SECTION 10: OUR EDUCATIONAL PHILOSOPHY
       --------------------------------------------------------- */
    .philosophy-banner-card {
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.04) 0%, rgba(255, 222, 27, 0.08) 100%);
        border: 2px solid var(--cca-border-gold);
        border-radius: 24px;
        padding: 45px 35px;
        box-shadow: var(--cca-card-shadow);
        text-align: center;
        max-width: 960px;
        margin: 0 auto;
    }

    .philo-verse-badge {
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

    .philosophy-banner-card blockquote {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(1.2rem, 2vw, 1.55rem);
        font-style: italic;
        color: var(--cca-navy-dark);
        line-height: 1.5;
        margin: 0 0 16px;
    }

    .philosophy-banner-card p {
        color: #475569;
        font-size: 1rem;
        line-height: 1.7;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 11: CALL TO ACTION
       --------------------------------------------------------- */
    .academics-cta-section {
        background: linear-gradient(135deg, var(--cca-navy) 0%, var(--cca-navy-dark) 100%);
        padding: 75px 0;
        color: #ffffff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .academics-cta-section::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, var(--cca-gold), var(--cca-red), var(--cca-gold));
    }

    .academics-cta-content {
        max-width: 760px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }

    .academics-cta-content h2 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(2rem, 3.5vw, 2.7rem);
        font-weight: 800;
        margin: 0 0 16px;
    }

    .academics-cta-content p {
        color: #e2e8f0;
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 0 32px;
    }

    .academics-cta-actions {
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
       RESPONSIVE BREAKPOINTS
       --------------------------------------------------------- */
    @media (max-width: 1200px) {
        .learning-areas-grid,
        .facilities-grid,
        .honors-quad-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .pillars-4-grid {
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

        .hero-wave {
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            display: block !important;
        }

        .hero-wave-yellow { height: 75px !important; }
        .hero-wave-red { height: 58px !important; }
        .hero-wave-blue { height: 42px !important; }

        .programs-tri-grid,
        .cocurricular-grid,
        .assessment-tri-grid {
            grid-template-columns: 1fr;
            gap: 30px;
        }

        .pathway-stepper-wrap {
            flex-wrap: wrap;
            justify-content: center;
            gap: 16px;
        }

        .pathway-stepper-wrap::before {
            display: none;
        }

        .pathway-step {
            flex: 0 0 calc(25% - 16px);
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

        .hero-badge-outer {
            margin-bottom: 16px;
        }

        .hero-badge-pill {
            font-size: 0.74rem;
            padding: 5px 14px;
            gap: 6px;
        }

        .section-heading {
            font-size: 1.65rem;
        }

        .learning-areas-grid,
        .pillars-4-grid,
        .facilities-grid,
        .honors-quad-grid {
            grid-template-columns: 1fr;
        }

        .pathway-step {
            flex: 0 0 calc(50% - 16px);
        }

        .academics-cta-actions {
            flex-direction: column;
            width: 100%;
        }

        .cta-btn-gold,
        .cta-btn-outline {
            width: 100%;
            justify-content: center;
        }

        .philosophy-banner-card {
            padding: 30px 20px;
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

<div class="academics-page-wrapper">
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
                    <span class="current">Academics</span>
                </nav>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span data-cms-key="programs.hero_badge">{{ $cms['programs.hero_badge'] ?? 'DepEd K–12 • Christ-Centered Curriculum' }}</span>
                        </div>
                    </div>
                </div>
                <h1 data-cms-key="programs.hero_title">{{ $cms['programs.hero_title'] ?? 'Academics' }}</h1>
                <div class="hero-tagline-quote" data-cms-key="programs.hero_subtitle">
                    {{ $cms['programs.hero_subtitle'] ?? 'Learning That Builds Wisdom, Character, and Purpose' }}
                </div>
                <p data-cms-key="programs.hero_desc">
                    {{ $cms['programs.hero_desc'] ?? 'At Christ Centered Academy of Lipa City Inc. (CCALCI), our academic curriculum is firmly anchored in Jesus Christ. We offer comprehensive, DepEd-aligned programs from Kindergarten to Grade 6 designed to develop the whole child—academically, physically, socially, emotionally, and spiritually—for God’s highest glory.' }}
                </p>
                <div>
                    <a href="#programs" class="hero-scroll-btn">
                        <span>Explore Our Programs</span>
                        <i data-lucide="arrow-down" style="width: 15px; height: 15px;"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 2: OUR ACADEMIC PROGRAMS (3 CARDS)
       ========================================================= --}}
    <section class="section-spacing" id="programs">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Comprehensive Educational Offerings</span>
                <h2 class="section-heading" data-cms-key="programs.section_programs_title">{{ $cms['programs.section_programs_title'] ?? 'Our Academic Programs' }}</h2>
                <p class="section-subheading" data-cms-key="programs.section_programs_subtitle">{{ $cms['programs.section_programs_subtitle'] ?? 'From early childhood discovery to elementary mastery, each level is structured with care, purpose, and Christian values.' }}</p>
            </div>

            <div class="programs-tri-grid">
                {{-- Kindergarten --}}
                <div class="program-card kindergarten">
                    <div class="program-icon-badge">
                        <i data-lucide="sun" style="width: 28px; height: 28px;"></i>
                    </div>
                    <span class="program-tag">Foundational Stage</span>
                    <h3 data-cms-key="programs.card_kinder_title">{{ $cms['programs.card_kinder_title'] ?? 'Kindergarten' }}</h3>
                    <div class="program-subtitle" data-cms-key="programs.card_kinder_subtitle">{{ $cms['programs.card_kinder_subtitle'] ?? 'Growing Through Exploration & Discovery (K1 & K2)' }}</div>
                    <p data-cms-key="programs.card_kinder_desc">
                        {{ $cms['programs.card_kinder_desc'] ?? 'A vibrant preparatory journey nurturing basic literacy, numeracy, oral expression, and personal independence under dedicated Christian teachers.' }}
                    </p>
                    <ul class="program-features-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Language &amp; Literacy:</strong> Reading and writing simple everyday words in English and Filipino.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Foundational Mathematics:</strong> Classification of colors, shapes, sizes, counting, telling time, addition &amp; subtraction.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Christian Values &amp; Filipino Pride:</strong> Honoring God as Supreme Creator and cultivating love for our country.</span>
                        </li>
                    </ul>
                </div>

                {{-- Primary Elementary (Grades 1-3) --}}
                <div class="program-card primary">
                    <div class="program-icon-badge">
                        <i data-lucide="book-open" style="width: 28px; height: 28px;"></i>
                    </div>
                    <span class="program-tag">Primary Level</span>
                    <h3 data-cms-key="programs.card_primary_title">{{ $cms['programs.card_primary_title'] ?? 'Grades 1–3' }}</h3>
                    <div class="program-subtitle" data-cms-key="programs.card_primary_subtitle">{{ $cms['programs.card_primary_subtitle'] ?? 'Core Mastery & Values Formation' }}</div>
                    <p data-cms-key="programs.card_primary_desc">
                        {{ $cms['programs.card_primary_desc'] ?? 'Building solid academic foundations through standard DepEd competencies, active reading programs, mental mathematics, and daily Bible integration.' }}
                    </p>
                    <ul class="program-features-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Core Literacies:</strong> Fluent reading, oral communication, and mathematical speed and accuracy.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Integrated Science &amp; Social Studies:</strong> Scientific observation, discovery of God&rsquo;s world, and community awareness.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Character &amp; Arts:</strong> Music, Arts, Physical Education, and Christian Living values.</span>
                        </li>
                    </ul>
                </div>

                {{-- Intermediate Elementary (Grades 4-6) --}}
                <div class="program-card elementary">
                    <div class="program-icon-badge">
                        <i data-lucide="graduation-cap" style="width: 28px; height: 28px;"></i>
                    </div>
                    <span class="program-tag">Intermediate Level</span>
                    <h3 data-cms-key="programs.card_inter_title">{{ $cms['programs.card_inter_title'] ?? 'Grades 4–6' }}</h3>
                    <div class="program-subtitle" data-cms-key="programs.card_inter_subtitle">{{ $cms['programs.card_inter_subtitle'] ?? 'Advanced Inquiry & Leadership Readiness' }}</div>
                    <p data-cms-key="programs.card_inter_desc">
                        {{ $cms['programs.card_inter_desc'] ?? 'Preparing learners for secondary school through critical thinking, laboratory inquiry, digital literacy, and leadership training anchored in God\'s Word.' }}
                    </p>
                    <ul class="program-features-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Advanced Academics:</strong> Higher mathematics, science experimentation, and analytical writing.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Technology &amp; Practical Arts:</strong> Computer applications, robotics orientation, and EPP/TLE home skills.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Leadership &amp; Service:</strong> Scouting, student council participation, and campus journalism.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 3: WHAT WILL YOUR CHILD LEARN? (8-CARD GRID)
       ========================================================= --}}
    <section class="section-spacing-alt" id="learning-areas">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Academic Curriculum &amp; Disciplines</span>
                <h2 class="section-heading">What Will Your Child Learn?</h2>
                <p class="section-subheading">A comprehensive learning framework designed to foster academic rigor, practical life abilities, and Christian character.</p>
            </div>

            <div class="learning-areas-grid">
                {{-- 1. Language & Communication --}}
                <div class="learning-area-card">
                    <div class="la-icon-box navy">
                        <i data-lucide="book-open" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Language &amp; Communication</h4>
                    <p>
                        Developing reading comprehension, writing, and expressive communication in English and Filipino, supported by our signature <strong>Reading and Oral Communication Skills</strong> program.
                    </p>
                </div>

                {{-- 2. Mathematics --}}
                <div class="learning-area-card">
                    <div class="la-icon-box gold">
                        <i data-lucide="calculator" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Mathematics</h4>
                    <p>
                        Building standard speed and accuracy in basic mathematical operations and applying mathematical concepts and principles to solve everyday life problems.
                    </p>
                </div>

                {{-- 3. Science & Inquiry --}}
                <div class="learning-area-card">
                    <div class="la-icon-box navy">
                        <i data-lucide="flask-conical" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Science &amp; Inquiry</h4>
                    <p>
                        Applying scientific processes: observation, comparison, contrast, classification, analysis, inference, measurement, experimentation, and verification.
                    </p>
                </div>

                {{-- 4. Arts & Music --}}
                <div class="learning-area-card">
                    <div class="la-icon-box purple">
                        <i data-lucide="palette" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Arts &amp; Music</h4>
                    <p>
                        Expressing creativity, performing Filipino folk songs and dances, and using God-given artistic and musical talents for the benefit of others and for God&rsquo;s glory.
                    </p>
                </div>

                {{-- 5. Physical Education & Health --}}
                <div class="learning-area-card">
                    <div class="la-icon-box red">
                        <i data-lucide="activity" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Physical Education &amp; Health</h4>
                    <p>
                        Fostering physical fitness, motor skills, and nutritional awareness with daily nourishment in our school canteen and mandatory veggie meals during Health Break.
                    </p>
                </div>

                {{-- 6. EPP / TLE --}}
                <div class="learning-area-card">
                    <div class="la-icon-box orange">
                        <i data-lucide="utensils" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>EPP / TLE &amp; Life Skills</h4>
                    <p>
                        Practical training in housekeeping, cooking, baking, sewing, table setting in Home Economics, plus carpentry and electrical works in Industrial Arts for Grades 5 and 6.
                    </p>
                </div>

                {{-- 7. Computer & Technology --}}
                <div class="learning-area-card">
                    <div class="la-icon-box teal">
                        <i data-lucide="monitor" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Computer &amp; Technology</h4>
                    <p>
                        Hands-on application of digital literacy and lessons in our dedicated Computer Lab, preparing pupils to navigate modern technologies responsibly.
                    </p>
                </div>

                {{-- 8. Robotics Education --}}
                <div class="learning-area-card">
                    <div class="la-icon-box indigo">
                        <i data-lucide="cpu" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Robotics Learning</h4>
                    <p>
                        Engaging in worthy technology- and robotics-related programs to train analytical thinking, problem-solving, and creative innovation to better lives.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 4: CHRIST-CENTERED WHOLE-CHILD DEVELOPMENT
       ========================================================= --}}
    <section class="whole-child-section" id="whole-child">
        <div class="container">
            <div class="whole-child-header">
                <span class="section-eyebrow" data-cms-key="programs.whole_child_eyebrow" style="color: var(--cca-gold);">{{ $cms['programs.whole_child_eyebrow'] ?? 'The Luke 2:52 Educational Foundation' }}</span>
                <h2 class="section-heading" data-cms-key="programs.whole_child_title" style="color: #ffffff; margin-bottom: 20px;">{{ $cms['programs.whole_child_title'] ?? 'More Than Academics' }}</h2>
                <blockquote data-cms-key="programs.whole_child_verse">
                    &ldquo;{{ $cms['programs.whole_child_verse'] ?? 'And Jesus grew in wisdom and stature, and in favor with God and men.' }}&rdquo;
                </blockquote>
                <cite data-cms-key="programs.whole_child_ref">&mdash; {{ $cms['programs.whole_child_ref'] ?? 'Luke 2:52' }} &mdash;</cite>
                <p data-cms-key="programs.whole_child_desc">
                    {{ $cms['programs.whole_child_desc'] ?? 'At CCALCI, we believe genuine education transforms the entire person. Our educational philosophy intentionally cultivates four interconnected dimensions of growth:' }}
                </p>
            </div>

            <div class="pillars-4-grid">
                <div class="wc-pillar-card">
                    <div class="wc-icon-wrap">
                        <i data-lucide="book-open" style="width: 24px; height: 24px;"></i>
                    </div>
                    <h4>Wisdom</h4>
                    <p>Instilling the truth that the fear of the Lord is the beginning of wisdom, gained through the Bible and applied in academic mastery and decisions.</p>
                </div>

                <div class="wc-pillar-card">
                    <div class="wc-icon-wrap">
                        <i data-lucide="activity" style="width: 24px; height: 24px;"></i>
                    </div>
                    <h4>Stature</h4>
                    <p>Providing physical fitness activities, sports, and healthy habits so students grow strong, active, and appreciative of family work and service.</p>
                </div>

                <div class="wc-pillar-card">
                    <div class="wc-icon-wrap">
                        <i data-lucide="heart" style="width: 24px; height: 24px;"></i>
                    </div>
                    <h4>Favor with God</h4>
                    <p>Guiding learners to recognize God&rsquo;s power and love in all His creations, developing a sincere and lasting relationship with their Lord and Savior.</p>
                </div>

                <div class="wc-pillar-card">
                    <div class="wc-icon-wrap">
                        <i data-lucide="users" style="width: 24px; height: 24px;"></i>
                    </div>
                    <h4>Favor with Men</h4>
                    <p>Training pupils to communicate politely, respect others, and act with integrity so they gain favor and become wholesome citizens of society.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 5: LEARNING BEYOND THE CLASSROOM
       ========================================================= --}}
    <section class="section-spacing" id="cocurricular">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Enrichment &amp; Co-Curriculars</span>
                <h2 class="section-heading">Learning Beyond the Classroom</h2>
                <p class="section-subheading">School-sponsored clubs and activities designed to develop God-given talents, build confidence, and encourage Christian camaraderie.</p>
            </div>

            <div class="cocurricular-grid">
                {{-- 1. Performing Arts --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon purple">
                            <i data-lucide="music" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_1_title">{{ $cms['programs.cocurricular_1_title'] ?? 'Performing Arts Clubs' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_1_desc">
                        {{ $cms['programs.cocurricular_1_desc'] ?? 'Music Club, Dance Club, Art Club, and Speech & Teatro Club nurture vocal, theatrical, and public speaking talents with confidence and humility for God’s glory.' }}
                    </p>
                </div>

                {{-- 2. Journalism --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon blue">
                            <i data-lucide="newspaper" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_2_title">{{ $cms['programs.cocurricular_2_title'] ?? 'Campus Journalism' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_2_desc">
                        {{ $cms['programs.cocurricular_2_desc'] ?? 'Students with talents in writing, drawing, and photography contribute to our annual school paper, “The Word,” printed and released at the end of the school year.' }}
                    </p>
                </div>

                {{-- 3. Student Leadership --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon gold">
                            <i data-lucide="users-round" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_3_title">{{ $cms['programs.cocurricular_3_title'] ?? 'Council of Students (COS)' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_3_desc">
                        {{ $cms['programs.cocurricular_3_desc'] ?? 'The elected student council representing the student body’s cause for a cause, guiding leadership, student initiatives, and community service with a faculty adviser.' }}
                    </p>
                </div>

                {{-- 4. Scouting --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon gold">
                            <i data-lucide="compass" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_4_title">{{ $cms['programs.cocurricular_4_title'] ?? 'Scouting Program' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_4_desc">
                        {{ $cms['programs.cocurricular_4_desc'] ?? 'DepEd-approved Boy Scouts (Boy Scout, Kab, Kid) and Girl Scouts (Girl, Star, Twinkler) building character, self-reliance, physical skills, and helpfulness to others.' }}
                    </p>
                </div>

                {{-- 5. Physical Activities & Sports --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon red">
                            <i data-lucide="trophy" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_5_title">{{ $cms['programs.cocurricular_5_title'] ?? 'Sports & Physical Fitness' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_5_desc">
                        {{ $cms['programs.cocurricular_5_desc'] ?? 'PE activities, playground games, and sports events that cultivate agility, healthy competition, team spirit, and energetic work habits among young CCAians.' }}
                    </p>
                </div>

                {{-- 6. Monthly Themed Celebrations --}}
                <div class="cocurricular-card">
                    <div class="cocurricular-card-top">
                        <div class="cocurricular-icon orange">
                            <i data-lucide="calendar" style="width: 24px; height: 24px;"></i>
                        </div>
                        <h4 data-cms-key="programs.cocurricular_6_title">{{ $cms['programs.cocurricular_6_title'] ?? 'Monthly Themed Celebrations' }}</h4>
                    </div>
                    <p data-cms-key="programs.cocurricular_6_desc">
                        {{ $cms['programs.cocurricular_6_desc'] ?? 'Monthly events (e.g., Buwan ng Kasarinlan, Science/Math Month, Book Month, Bible & ESP Month, Arts Month) that integrate subjects into performance grades and culminated in Thanksgiving services.' }}
                    </p>
                </div>
            </div>

            <div class="cocurricular-banner-why">
                <h4>Why School-Sponsored Activities Matter at CCA</h4>
                <p style="color: #475569; max-width: 780px; margin: 0 auto; font-size: 0.94rem; line-height: 1.65;">
                    Every school activity provides an opportunity for students to develop their God-given gifts, enhance their confidence in front of people, encourage Christian fellowship, and improve their academic performance grades in corresponding learning areas.
                </p>
                <div class="cocurricular-tags-wrap">
                    <span class="cocurricular-tag"><i data-lucide="palette" style="width: 13px; height: 13px;"></i> Showcase Talents</span>
                    <span class="cocurricular-tag"><i data-lucide="shield" style="width: 13px; height: 13px;"></i> Build Self-Confidence</span>
                    <span class="cocurricular-tag"><i data-lucide="heart" style="width: 13px; height: 13px;"></i> Encourage Camaraderie</span>
                    <span class="cocurricular-tag"><i data-lucide="award" style="width: 13px; height: 13px;"></i> Discover Leadership</span>
                    <span class="cocurricular-tag"><i data-lucide="star" style="width: 13px; height: 13px;"></i> Glorify God</span>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 6: OUR LEARNING FACILITIES
       ========================================================= --}}
    <section class="section-spacing-alt" id="facilities">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Campus Infrastructure</span>
                <h2 class="section-heading">Learning Spaces</h2>
                <p class="section-subheading">Dedicated facilities provided by God to support classroom lessons, laboratory experiments, creative arts, and physical wellness.</p>
            </div>

            <div class="facilities-grid">
                {{-- 1. Classrooms --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="layout-grid" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_1_title">{{ $cms['programs.facility_1_title'] ?? 'Seven Classrooms' }}</h4>
                    <p data-cms-key="programs.facility_1_desc">{{ $cms['programs.facility_1_desc'] ?? 'Equipped with washing and toilet facilities, manipulatives and toys for early learners, open project drying areas, and televisions for educational use.' }}</p>
                </div>

                {{-- 2. Library --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="library" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_2_title">{{ $cms['programs.facility_2_title'] ?? 'School Library' }}</h4>
                    <p data-cms-key="programs.facility_2_desc">{{ $cms['programs.facility_2_desc'] ?? 'A haven for book lovers with weekly dedicated class reading periods (at least 1 hour per week), managed by our librarian with a logbook system.' }}</p>
                </div>

                {{-- 3. Science Room / Lab --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="microscope" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_3_title">{{ $cms['programs.facility_3_title'] ?? 'Science Room / Lab' }}</h4>
                    <p data-cms-key="programs.facility_3_desc">{{ $cms['programs.facility_3_desc'] ?? 'Contains basic apparatus and materials for simple scientific experiments and hands-on discovery under the supervision of science teachers.' }}</p>
                </div>

                {{-- 4. Computer Lab --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="monitor-dot" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_4_title">{{ $cms['programs.facility_4_title'] ?? 'Computer Lab' }}</h4>
                    <p data-cms-key="programs.facility_4_desc">{{ $cms['programs.facility_4_desc'] ?? 'Dedicated digital workstations where pupils apply lessons learned in computer class, digital literacy, and technology programs.' }}</p>
                </div>

                {{-- 5. Industrial Arts Room --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="hammer" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_5_title">{{ $cms['programs.facility_5_title'] ?? 'Industrial Arts Room' }}</h4>
                    <p data-cms-key="programs.facility_5_desc">{{ $cms['programs.facility_5_desc'] ?? 'A specialized workshop where Grades 5 and 6 pupils learn practical carpentry and electrical works as part of their EPP and TLE classes.' }}</p>
                </div>

                {{-- 6. Home Economics Room --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="home" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_6_title">{{ $cms['programs.facility_6_title'] ?? 'Home Economics Room' }}</h4>
                    <p data-cms-key="programs.facility_6_desc">{{ $cms['programs.facility_6_desc'] ?? 'Equipped with piano, sala set, dining table, sewing machine, TV, gas range with oven, bedroom, and restroom for cooking, baking, and housekeeping.' }}</p>
                </div>

                {{-- 7. The Playground --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="smile" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_7_title">{{ $cms['programs.facility_7_title'] ?? 'The Playground' }}</h4>
                    <p data-cms-key="programs.facility_7_desc">{{ $cms['programs.facility_7_desc'] ?? 'A dedicated outdoor play space featuring a mini-half basketball court, swings, slide, see-saw, and rocking steel bench for PE and free time.' }}</p>
                </div>

                {{-- 8. School Canteen --}}
                <div class="facility-card">
                    <div class="facility-icon-wrap">
                        <i data-lucide="coffee" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.facility_8_title">{{ $cms['programs.facility_8_title'] ?? 'School Canteen' }}</h4>
                    <p data-cms-key="programs.facility_8_desc">{{ $cms['programs.facility_8_desc'] ?? 'Housed in our annex building, serving daily healthy snacks, nourishing lunch meals, and mandatory veggie meals during Health Break.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 7: HOW WE ASSESS LEARNING
       ========================================================= --}}
    <section class="section-spacing" id="assessment">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Measurement &amp; Feedback</span>
                <h2 class="section-heading">How We Assess Learning</h2>
                <p class="section-subheading">A standard- and competency-based grading system mandated by DepEd that tracks progress and provides constructive feedback.</p>
            </div>

            <div class="assessment-tri-grid">
                {{-- Kindergarten Assessment --}}
                <div class="assessment-card">
                    <span class="assess-tag">Kindergarten Level (K1 &amp; K2)</span>
                    <h4>ECD Checklist &amp; Growth Portfolio</h4>
                    <p>
                        Kindergarten learners are assessed each quarter through writing samples, activity sheets, artworks, and oral exercises recorded on the Early Childhood Development (ECD) Checklist.
                    </p>
                    <div class="grading-weight-bars">
                        <div class="weight-item">
                            <span>Assessment Descriptors</span>
                            <span class="weight-pill blue">Consistent / Developing / Rarely</span>
                        </div>
                    </div>
                </div>

                {{-- Primary Elementary (Grades 1-3) --}}
                <div class="assessment-card">
                    <span class="assess-tag">Primary Level (Grades 1–3)</span>
                    <h4>Core Foundational Assessment</h4>
                    <p>
                        Primary pupils are evaluated on basic literacy, mental mathematics, science inquiry, and Christian values through progressive quarterly written works and performance tasks.
                    </p>
                    <div class="grading-weight-bars">
                        <div class="weight-item">
                            <span>Summative &amp; Performance</span>
                            <span class="weight-pill gold">Standard 75 Passing Mark</span>
                        </div>
                    </div>
                </div>

                {{-- Intermediate Grades 4-6 Assessment --}}
                <div class="assessment-card elem">
                    <span class="assess-tag">Intermediate (Grades 4–6 DepEd Framework)</span>
                    <h4>Summative Assessment Components</h4>
                    <p>
                        Grade School learners are evaluated on raw summative scores across three core components, transmuted to the standard 75 passing mark on Form 9 report cards.
                    </p>
                    <div class="grading-weight-bars">
                        <div class="weight-item">
                            <span>Written Work</span>
                            <span class="weight-pill blue">20% Weight</span>
                        </div>
                        <div class="weight-item">
                            <span>Performance Tasks</span>
                            <span class="weight-pill gold">50% Weight</span>
                        </div>
                        <div class="weight-item">
                            <span>Quarterly Assessment</span>
                            <span class="weight-pill gold">30% Weight</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 8: DEVELOPING EXCELLENCE (HONORS & AWARDS)
       ========================================================= --}}
    <section class="section-spacing-alt" id="honors">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Academic Recognition &amp; Honors</span>
                <h2 class="section-heading">Celebrating Growth &amp; Excellence</h2>
                <p class="section-subheading">Recognizing consistent demonstration of Christian character, academic effort, and exemplary God-given abilities.</p>
            </div>

            <div class="honors-quad-grid">
                {{-- Academic Excellence --}}
                <div class="honor-card">
                    <div class="honor-icon">
                        <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.honor_1_title">{{ $cms['programs.honor_1_title'] ?? 'Academic Excellence Awards' }}</h4>
                    <p data-cms-key="programs.honor_1_desc">
                        {{ $cms['programs.honor_1_desc'] ?? 'Awarded quarterly and at year-end: With Highest Honors (98–100), With High Honors (95–97), and With Honors (90–94) for learners with no grade below 83 and outstanding writing marks.' }}
                    </p>
                </div>

                {{-- Biblical Character Awards --}}
                <div class="honor-card">
                    <div class="honor-icon">
                        <i data-lucide="book-heart" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.honor_2_title">{{ $cms['programs.honor_2_title'] ?? 'Biblical Character Awards' }}</h4>
                    <p data-cms-key="programs.honor_2_desc">
                        {{ $cms['programs.honor_2_desc'] ?? 'Recognizing exemplary virtues: Abraham (Faithfulness), Moses (Leadership), Esther/David (Courage), Ruth (Kindness), Little Lad (Generosity), Samuel (God’s Word), Daniel (Prayerfulness), and Jacob (Perseverance).' }}
                    </p>
                </div>

                {{-- Model Pupil Awards --}}
                <div class="honor-card">
                    <div class="honor-icon">
                        <i data-lucide="user-check" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.honor_3_title">{{ $cms['programs.honor_3_title'] ?? 'Model Pupil Awards' }}</h4>
                    <p data-cms-key="programs.honor_3_desc">
                        {{ $cms['programs.honor_3_desc'] ?? 'Bestowed on Kindergarten and Grade School pupils who embody exemplary character, obedience, and excellence in all areas as Jesus Christ did in Luke 2:52.' }}
                    </p>
                </div>

                {{-- Graduation Special Awards --}}
                <div class="honor-card">
                    <div class="honor-icon">
                        <i data-lucide="medal" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="programs.honor_4_title">{{ $cms['programs.honor_4_title'] ?? 'Graduation Special Honors' }}</h4>
                    <p data-cms-key="programs.honor_4_desc">
                        {{ $cms['programs.honor_4_desc'] ?? 'Conferred at Commencement: Loyalty Award, Athlete of the Year, Cultural Award, Campus Journalism, Eloquence, Handiwork, Young Mathematician & Scientist, Techno Whiz, Entrepreneur, and Scouting Awards.' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 9: THE CCA ACADEMIC PATHWAY (STEPPER)
       ========================================================= --}}
    <section class="section-spacing" id="pathway">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Progression of Learning</span>
                <h2 class="section-heading">The CCA Academic Pathway</h2>
                <p class="section-subheading">A continuous educational journey from early childhood foundation to elementary graduation readiness.</p>
            </div>

            <div class="pathway-stepper-wrap">
                <div class="pathway-step kinder">
                    <div class="step-circle">K1/K2</div>
                    <span class="step-label">Kinder</span>
                </div>
                <div class="pathway-step">
                    <div class="step-circle">G1</div>
                    <span class="step-label">Grade 1</span>
                </div>
                <div class="pathway-step">
                    <div class="step-circle">G2</div>
                    <span class="step-label">Grade 2</span>
                </div>
                <div class="pathway-step">
                    <div class="step-circle">G3</div>
                    <span class="step-label">Grade 3</span>
                </div>
                <div class="pathway-step">
                    <div class="step-circle">G4</div>
                    <span class="step-label">Grade 4</span>
                </div>
                <div class="pathway-step">
                    <div class="step-circle">G5</div>
                    <span class="step-label">Grade 5</span>
                </div>
                <div class="pathway-step grad">
                    <div class="step-circle">G6</div>
                    <span class="step-label">Grade 6</span>
                </div>
            </div>

            <div class="pathway-caption">
                Growing from Kindergarten foundations to elementary readiness, knowledge, skills, and Christian character.
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 10: OUR EDUCATIONAL PHILOSOPHY
       ========================================================= --}}
    <section class="section-spacing-alt" id="philosophy">
        <div class="container">
            <div class="philosophy-banner-card">
                <div class="philo-verse-badge">
                    <i data-lucide="book-marked" style="width: 14px; height: 14px;"></i>
                    <span>Educational Philosophy</span>
                </div>
                <blockquote>
                    &ldquo;The fear of the LORD is the beginning of knowledge.&rdquo; &mdash; Proverbs 1:7
                </blockquote>
                <p>
                    At CCALCI, we believe that good instruction begets good learning. Our academic program is not limited to textbook achievement—it strives to develop knowledge, skills, character, faith, responsibility, communication, creativity, physical health, social grace, and practical life abilities. Our teachers serve as the living curriculum in the classroom, modeling consistent Christian lives and guiding students to do all things for God&rsquo;s glory.
                </p>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 11: CALL TO ACTION
       ========================================================= --}}
    <section class="academics-cta-section" id="cta">
        <div class="container">
            <div class="academics-cta-content">
                <h2 data-cms-key="programs.cta_title">{{ $cms['programs.cta_title'] ?? "Begin Your Child's Learning Journey at CCA" }}</h2>
                <p data-cms-key="programs.cta_body">
                    {{ $cms['programs.cta_body'] ?? 'Discover quality, Christ-centered education from Kindergarten to Grade 6. Experience a caring academic community that nurtures the whole child for God\'s glory.' }}
                </p>
                <div class="academics-cta-actions">
                    <a href="{{ route('admissions') }}" class="cta-btn-gold">
                        <i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i>
                        <span>Explore Admissions</span>
                    </a>
                    <a href="{{ route('contact') }}" class="cta-btn-outline">
                        <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
                        <span>Contact Our Office</span>
                    </a>
                    <a href="{{ route('about') }}" class="cta-btn-outline">
                        <i data-lucide="shield" style="width: 18px; height: 18px;"></i>
                        <span>Learn About CCA</span>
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
        ['id' => 'programs', 'label' => 'Academic Levels', 'icon' => 'graduation-cap', 'color' => 'icon-navy'],
        ['id' => 'learning-areas', 'label' => 'Curriculum', 'icon' => 'book-open', 'color' => 'icon-red'],
        ['id' => 'cocurricular', 'label' => 'Co-Curricular', 'icon' => 'trophy', 'color' => 'icon-yellow'],
        ['id' => 'facilities', 'label' => 'Facilities', 'icon' => 'school', 'color' => 'icon-navy'],
        ['id' => 'honors', 'label' => 'Honors & Awards', 'icon' => 'award', 'color' => 'icon-red'],
    ]
])
@endsection
