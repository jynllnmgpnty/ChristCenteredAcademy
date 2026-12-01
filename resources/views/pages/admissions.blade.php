@extends('layouts.app')

@section('title', 'Admissions & Enrollment | Christ Centered Academy of Lipa City, Inc.')
@section('meta_description', 'Official admissions and enrollment guide for Christ Centered Academy of Lipa City Inc. (CCALCI). Review admission requirements for Kindergarten and Grades 1–6, tuition payment modes, sibling discounts, and campus policies grounded in the CCA Student Handbook.')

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
            'name' => 'Admissions & Enrollment',
            'item' => route('admissions'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       ADMISSIONS — CCA OFFICIAL BRAND DESIGN SYSTEM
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

    .admissions-page-wrapper {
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
       SECTION 2: ENROLLMENT COMMITMENT & WELCOME
       --------------------------------------------------------- */
    .commitment-card {
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.03) 0%, rgba(255, 222, 27, 0.06) 100%);
        border: 2px solid var(--cca-border-gold);
        border-radius: 22px;
        padding: 40px 32px;
        box-shadow: var(--cca-card-shadow);
        margin-bottom: 40px;
        position: relative;
    }

    .commitment-card blockquote {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 1.15rem;
        font-style: italic;
        color: var(--cca-navy-dark);
        line-height: 1.65;
        margin: 0 0 20px;
        position: relative;
        padding-left: 24px;
        border-left: 4px solid var(--cca-gold-dark);
    }

    .commitment-tri-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
        margin-top: 28px;
    }

    .comm-pillar-box {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 16px;
        padding: 24px 20px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    .comm-pillar-box h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.08rem;
        font-weight: 800;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .comm-pillar-box h4 i {
        color: var(--cca-gold-dark);
    }

    .comm-pillar-box p {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 3: ADMISSION REQUIREMENTS (3 CARDS)
       --------------------------------------------------------- */
    .requirements-tri-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 28px;
        align-items: stretch;
    }

    .req-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        padding: 34px 26px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .req-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--cca-card-hover);
    }

    .req-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
    }

    .req-card.early::before { background: linear-gradient(90deg, var(--cca-gold-dark), var(--cca-gold)); }
    .req-card.transferee::before { background: linear-gradient(90deg, var(--cca-navy), #3b82f6); }
    .req-card.returning::before { background: linear-gradient(90deg, var(--cca-red), #f97316); }

    .req-card-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 18px;
    }

    .early .req-card-icon { background: #fefce8; color: var(--cca-gold-dark); border: 1px solid #fef08a; }
    .transferee .req-card-icon { background: #eff6ff; color: var(--cca-navy); border: 1px solid #bfdbfe; }
    .returning .req-card-icon { background: #fef2f2; color: var(--cca-red); border: 1px solid #fecaca; }

    .req-tag {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--cca-gold-dark);
        margin-bottom: 4px;
        display: block;
    }

    .req-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.4rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .req-subtitle {
        color: #64748b;
        font-size: 0.88rem;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .req-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: auto;
    }

    .req-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.88rem;
        color: #334155;
        line-height: 1.45;
    }

    .req-list li i {
        flex-shrink: 0;
        margin-top: 3px;
    }

    .early .req-list li i { color: var(--cca-gold-dark); }
    .transferee .req-list li i { color: var(--cca-navy); }
    .returning .req-list li i { color: var(--cca-red); }

    /* ---------------------------------------------------------
       SECTION 4: 5-STEP ENROLLMENT PROCESS
       --------------------------------------------------------- */
    .steps-5-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 18px;
        position: relative;
    }

    .enroll-step-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 26px 18px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        transition: transform 0.25s ease, border-color 0.25s ease;
    }

    .enroll-step-card:hover {
        transform: translateY(-5px);
        border-color: var(--cca-gold-dark);
        box-shadow: var(--cca-card-hover);
    }

    .step-number-badge {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: var(--cca-navy);
        color: #ffffff;
        font-family: 'Outfit', sans-serif;
        font-size: 1.15rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
        box-shadow: 0 4px 10px rgba(20, 58, 145, 0.2);
    }

    .enroll-step-card.step-1 .step-number-badge { background: var(--cca-navy); }
    .enroll-step-card.step-2 .step-number-badge { background: var(--cca-navy-dark); }
    .enroll-step-card.step-3 .step-number-badge { background: var(--cca-gold-dark); color: #ffffff; }
    .enroll-step-card.step-4 .step-number-badge { background: var(--cca-red); }
    .enroll-step-card.step-5 .step-number-badge { background: var(--cca-navy); }

    .enroll-step-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .enroll-step-card p {
        color: #64748b;
        font-size: 0.85rem;
        line-height: 1.5;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 5: TUITION & PAYMENT SCHEMES
       --------------------------------------------------------- */
    .payment-plans-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }

    .payment-plan-card {
        background: #ffffff;
        border: 2px solid var(--cca-border);
        border-radius: 22px;
        padding: 36px 30px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .payment-plan-card.highlight {
        border-color: var(--cca-gold-dark);
        background: linear-gradient(180deg, #ffffff 0%, #fefdf8 100%);
    }

    .plan-badge {
        position: absolute;
        top: 20px;
        right: 20px;
        padding: 4px 12px;
        background: #fefce8;
        color: var(--cca-gold-dark);
        border: 1px solid #fef08a;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .payment-plan-card h3 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.6rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .plan-desc {
        color: #64748b;
        font-size: 0.92rem;
        line-height: 1.6;
        margin-bottom: 22px;
    }

    .plan-breakdown-list {
        list-style: none;
        padding: 0;
        margin: 0 0 24px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: auto;
    }

    .plan-breakdown-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.9rem;
        color: #334155;
        line-height: 1.5;
    }

    .plan-breakdown-list li i {
        color: var(--cca-navy);
        flex-shrink: 0;
        margin-top: 3px;
    }

    .payment-notice-banner {
        margin-top: 32px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 14px;
        padding: 18px 24px;
        font-size: 0.88rem;
        color: #475569;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .payment-notice-banner i {
        color: var(--cca-navy);
        flex-shrink: 0;
    }

    /* ---------------------------------------------------------
       SECTION 6: FINANCIAL ASSISTANCE & DISCOUNTS
       --------------------------------------------------------- */
    .discounts-quad-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 22px;
    }

    .discount-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 28px 20px;
        box-shadow: var(--cca-card-shadow);
        transition: transform 0.25s ease;
        display: flex;
        flex-direction: column;
    }

    .discount-card:hover {
        transform: translateY(-4px);
    }

    .discount-icon-box {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 222, 27, 0.15);
        color: var(--cca-gold-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .discount-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.12rem;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .discount-card p {
        color: #64748b;
        font-size: 0.86rem;
        line-height: 1.55;
        margin: 0;
    }

    .discount-rule-banner {
        margin-top: 30px;
        background: linear-gradient(135deg, rgba(20, 58, 145, 0.04) 0%, rgba(255, 222, 27, 0.08) 100%);
        border: 1px solid var(--cca-border-gold);
        border-radius: 16px;
        padding: 20px 24px;
        text-align: center;
        font-size: 0.9rem;
        color: var(--cca-navy-dark);
        font-weight: 600;
    }

    /* ---------------------------------------------------------
       SECTION 7: REFUND & WITHDRAWAL POLICY
       --------------------------------------------------------- */
    .refund-table-wrap {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--cca-card-shadow);
        max-width: 900px;
        margin: 0 auto;
    }

    .refund-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .refund-table th {
        background: var(--cca-navy);
        color: #ffffff;
        padding: 16px 20px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.92rem;
        font-weight: 800;
        letter-spacing: 0.02em;
    }

    .refund-table td {
        padding: 16px 20px;
        font-size: 0.88rem;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        line-height: 1.5;
    }

    .refund-table tr:last-child td {
        border-bottom: none;
    }

    .refund-table tr:nth-child(even) td {
        background: #f8fafc;
    }

    .refund-rate-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-weight: 800;
        font-size: 0.8rem;
        background: #eff6ff;
        color: var(--cca-navy);
        border: 1px solid #bfdbfe;
    }

    /* ---------------------------------------------------------
       SECTION 8: CAMPUS SAFETY & DAILY GUIDELINES
       --------------------------------------------------------- */
    .safety-quad-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 22px;
    }

    .safety-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 18px;
        padding: 26px 20px;
        box-shadow: var(--cca-card-shadow);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .safety-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(20, 58, 145, 0.08);
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .safety-card h4 {
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
    }

    .safety-card p {
        color: #64748b;
        font-size: 0.86rem;
        line-height: 1.55;
        margin: 0;
    }

    /* ---------------------------------------------------------
       SECTION 9: LIVE SCHOOL & ADMISSIONS CALENDAR
       --------------------------------------------------------- */
    .calendar-container-card {
        background: #ffffff;
        border: 1px solid var(--cca-border);
        border-radius: 20px;
        box-shadow: var(--cca-card-shadow);
        overflow: hidden;
    }

    .calendar-header-bar {
        padding: 20px 26px;
        background: #f8fafc;
        border-bottom: 1px solid var(--cca-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .cal-title-grp {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .cal-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: var(--cca-gold);
        color: var(--cca-navy-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    .cal-title-grp h4 {
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        color: var(--cca-navy-dark);
        font-size: 1.15rem;
        margin: 0;
    }

    .cal-title-grp small {
        color: #64748b;
        font-size: 0.82rem;
    }

    .btn-full-cal {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--cca-navy);
        text-decoration: none;
        padding: 7px 16px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        transition: all 0.2s ease;
    }

    .btn-full-cal:hover {
        background: var(--cca-navy);
        color: #ffffff !important;
    }

    .calendar-body-content {
        padding: 24px 26px;
    }

    .calendar-legend-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
    }

    .legend-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .legend-badge.holiday { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .legend-badge.exam { background: #fefce8; color: #b45309; border: 1px solid #fef08a; }
    .legend-badge.inset { background: #f3e8ff; color: #7e22ce; border: 1px solid #e9d5ff; }
    .legend-badge.activity { background: #eff6ff; color: var(--cca-navy); border: 1px solid #bfdbfe; }

    .cal-events-scroll {
        max-height: 420px;
        overflow-y: auto;
        padding-right: 6px;
    }

    .cal-month-divider {
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        font-size: 1.05rem;
        color: var(--cca-navy-dark);
        padding-bottom: 6px;
        border-bottom: 2px solid var(--cca-gold);
        margin: 20px 0 14px;
    }

    .cal-event-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 14px 18px;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid var(--cca-border);
        margin-bottom: 10px;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .cal-event-item:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    .cal-event-date {
        min-width: 130px;
        font-size: 0.86rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }

    .cal-event-details {
        flex: 1;
    }

    .cal-event-name {
        font-weight: 800;
        font-size: 0.95rem;
        color: #1e293b;
    }

    .cal-event-desc {
        font-size: 0.84rem;
        color: #64748b;
        margin-top: 2px;
    }

    /* ---------------------------------------------------------
       SECTION 10: CALL TO ACTION
       --------------------------------------------------------- */
    .admissions-cta-section {
        background: linear-gradient(135deg, var(--cca-navy) 0%, var(--cca-navy-dark) 100%);
        padding: 75px 0;
        color: #ffffff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .admissions-cta-section::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, var(--cca-gold), var(--cca-red), var(--cca-gold));
    }

    .admissions-cta-content {
        max-width: 760px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }

    .admissions-cta-content h2 {
        color: #ffffff;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(2rem, 3.5vw, 2.7rem);
        font-weight: 800;
        margin: 0 0 16px;
    }

    .admissions-cta-content p {
        color: #e2e8f0;
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 0 32px;
    }

    .admissions-cta-actions {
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
        .steps-5-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        .discounts-quad-grid,
        .safety-quad-grid {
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

        .commitment-tri-grid,
        .requirements-tri-grid,
        .payment-plans-grid {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .steps-5-grid {
            grid-template-columns: 1fr 1fr;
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

        .steps-5-grid,
        .discounts-quad-grid,
        .safety-quad-grid {
            grid-template-columns: 1fr;
        }

        .admissions-cta-actions {
            flex-direction: column;
            width: 100%;
        }

        .cta-btn-gold,
        .cta-btn-outline {
            width: 100%;
            justify-content: center;
        }

        .cal-event-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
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

<div class="admissions-page-wrapper">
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
                    <span class="current">Admissions</span>
                </nav>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span data-cms-key="admissions.hero_badge">{{ $cms['admissions.hero_badge'] ?? 'Enrollment • Kindergarten • Grades 1–6' }}</span>
                        </div>
                    </div>
                </div>
                <h1 data-cms-key="admissions.hero_title">{{ $cms['admissions.hero_title'] ?? 'Admissions & Enrollment' }}</h1>
                <div class="hero-tagline-quote" data-cms-key="admissions.hero_subtitle">
                    {{ $cms['admissions.hero_subtitle'] ?? 'Begin Your Child\'s Christ-Centered Academic Journey' }}
                </div>
                <p data-cms-key="admissions.hero_desc">
                    {{ $cms['admissions.hero_desc'] ?? 'Welcome to Christ Centered Academy of Lipa City Inc. (CCALCI). We partner with parents to provide a nurturing, high-standard Christian education. Explore our requirements, enrollment steps, payment options, and school policies below.' }}
                </p>
                <div>
                    <a href="#requirements" class="hero-scroll-btn">
                        <span>View Requirements &amp; Steps</span>
                        <i data-lucide="arrow-down" style="width: 15px; height: 15px;"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 2: ENROLLMENT COMMITMENT & WELCOME
       ========================================================= --}}
    <section class="section-spacing" id="welcome-commitment">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow" data-cms-key="admissions.welcome_eyebrow">{{ $cms['admissions.welcome_eyebrow'] ?? 'A Covenant of Partnership' }}</span>
                <h2 class="section-heading" data-cms-key="admissions.welcome_title">{{ $cms['admissions.welcome_title'] ?? 'Welcome to the CCA Family' }}</h2>
                <p class="section-subheading" data-cms-key="admissions.welcome_subtitle">{{ $cms['admissions.welcome_subtitle'] ?? 'Enrolment at CCALCI represents a mutual commitment between the school, the student, and the home to pursue academic growth and Christian character.' }}</p>
            </div>

            <div class="commitment-card">
                <blockquote data-cms-key="admissions.commitment_quote">
                    &ldquo;{{ $cms['admissions.commitment_quote'] ?? 'Enrolment as a pupil in CCALCI is taken as an expressed willingness of the pupil and parents or guardians to abide by and commit to the rules and regulations of the school, join in all school-sponsored or related activities, and respect and adhere to the core values expected of a member of the CCALCI family.' }}&rdquo;
                </blockquote>
                <div style="font-size: 0.88rem; font-weight: 700; color: var(--cca-gold-dark); text-transform: uppercase; letter-spacing: 0.05em; text-align: right;">
                    &mdash; CCA Student Handbook, Section on Enrolment
                </div>

                <div class="commitment-tri-grid">
                    <div class="comm-pillar-box">
                        <h4 data-cms-key="admissions.pillar_1_title"><i data-lucide="shield-check" style="width: 20px; height: 20px;"></i> {{ $cms['admissions.pillar_1_title'] ?? 'School Regulations' }}</h4>
                        <p data-cms-key="admissions.pillar_1_desc">{{ $cms['admissions.pillar_1_desc'] ?? 'Commitment to standard school policies, attendance, proper attire, and student code of conduct modeled after Christ.' }}</p>
                    </div>

                    <div class="comm-pillar-box">
                        <h4 data-cms-key="admissions.pillar_2_title"><i data-lucide="activity" style="width: 20px; height: 20px;"></i> {{ $cms['admissions.pillar_2_title'] ?? 'Active Participation' }}</h4>
                        <p data-cms-key="admissions.pillar_2_desc">{{ $cms['admissions.pillar_2_desc'] ?? 'Eagerness to participate in school-sponsored events, academic celebrations, scouting, clubs, and co-curricular programs.' }}</p>
                    </div>

                    <div class="comm-pillar-box">
                        <h4 data-cms-key="admissions.pillar_3_title"><i data-lucide="heart-handshake" style="width: 20px; height: 20px;"></i> {{ $cms['admissions.pillar_3_title'] ?? 'Christian Core Values' }}</h4>
                        <p data-cms-key="admissions.pillar_3_desc">{{ $cms['admissions.pillar_3_desc'] ?? 'Upholding Godliness, love, respect, honesty, and whole-child development across home, campus, and community.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 3: ADMISSION REQUIREMENTS (3 CARDS)
       ========================================================= --}}
    <section class="section-spacing-alt" id="requirements">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Required Documents &amp; Credentials</span>
                <h2 class="section-heading">Admission Requirements</h2>
                <p class="section-subheading">Please prepare the necessary original and photocopied credentials according to your child&rsquo;s grade level.</p>
            </div>

            <div class="requirements-tri-grid">
                {{-- Early Childhood --}}
                <div class="req-card early">
                    <div class="req-card-icon">
                        <i data-lucide="baby" style="width: 26px; height: 26px;"></i>
                    </div>
                    <span class="req-tag">New Pupils</span>
                    <h3>Kindergarten (Kinder)</h3>
                    <div class="req-subtitle">Early Childhood Foundation</div>
                    <ul class="req-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Original Birth Certificate:</strong> Issued by PSA, NSO, or the Local Civil Registrar.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Registration Form:</strong> Completely filled out and signed by parent or guardian.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>2x2 ID Photos:</strong> Recent colored photos with white background for student record.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Fetcher&rsquo;s ID Form:</strong> Designation of authorized fetchers for campus safety.</span>
                        </li>
                    </ul>
                </div>

                {{-- Elementary Transferees --}}
                <div class="req-card transferee">
                    <div class="req-card-icon">
                        <i data-lucide="file-text" style="width: 26px; height: 26px;"></i>
                    </div>
                    <span class="req-tag">Transferees</span>
                    <h3>Grades 1 to 6</h3>
                    <div class="req-subtitle">Elementary School Level</div>
                    <ul class="req-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Original Birth Certificate:</strong> PSA / NSO copy for official DepEd LRN tracking.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Form 9 (Report Card / Form 138):</strong> Official progress report signed by previous school head.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Form 10 (Permanent Record / Form 137):</strong> School-to-school transmittal of academic record.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Good Moral Certificate:</strong> Issued by previous school confirming conduct and character.</span>
                        </li>
                    </ul>
                </div>

                {{-- Returning Students --}}
                <div class="req-card returning">
                    <div class="req-card-icon">
                        <i data-lucide="user-check" style="width: 26px; height: 26px;"></i>
                    </div>
                    <span class="req-tag">Continuing CCAians</span>
                    <h3>Old / Returning Pupils</h3>
                    <div class="req-subtitle">Annual Re-enrollment</div>
                    <ul class="req-list">
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Previous Year Form 9:</strong> Official CCA report card showing grade promotion.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Business Office Clearance:</strong> Full settlement of prior school year dues and assessments.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Updated Re-enrollment Form:</strong> Contact info and emergency medical updates.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                            <span><strong>Fetcher&rsquo;s ID Renewal:</strong> Updated authorized fetcher credentials.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 4: 5-STEP ENROLLMENT PROCESS
       ========================================================= --}}
    <section class="section-spacing" id="enrollment-process">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Clear &amp; Seamless Pathway</span>
                <h2 class="section-heading">5-Step Enrollment Process</h2>
                <p class="section-subheading">Follow these simple steps from inquiry to official registration to join the CCA academic family.</p>
            </div>

            <div class="steps-5-grid">
                {{-- Step 1 --}}
                <div class="enroll-step-card step-1">
                    <div class="step-number-badge">1</div>
                    <h4 data-cms-key="admissions.step_1_title">{{ $cms['admissions.step_1_title'] ?? 'Inquire & Visit' }}</h4>
                    <p data-cms-key="admissions.step_1_desc">{{ $cms['admissions.step_1_desc'] ?? 'Contact our Business Office or visit our campus in Purok 1, Inosluban, Lipa City for enrollment inquiries.' }}</p>
                </div>

                {{-- Step 2 --}}
                <div class="enroll-step-card step-2">
                    <div class="step-number-badge">2</div>
                    <h4 data-cms-key="admissions.step_2_title">{{ $cms['admissions.step_2_title'] ?? 'Submit Papers' }}</h4>
                    <p data-cms-key="admissions.step_2_desc">{{ $cms['admissions.step_2_desc'] ?? 'Submit the original PSA Birth Certificate, Form 9 (Report Card), and required documents to the registrar.' }}</p>
                </div>

                {{-- Step 3 --}}
                <div class="enroll-step-card step-3">
                    <div class="step-number-badge">3</div>
                    <h4 data-cms-key="admissions.step_3_title">{{ $cms['admissions.step_3_title'] ?? 'Assessment' }}</h4>
                    <p data-cms-key="admissions.step_3_desc">{{ $cms['admissions.step_3_desc'] ?? 'Pupils take a brief readiness assessment or interview to determine learning placement and developmental needs.' }}</p>
                </div>

                {{-- Step 4 --}}
                <div class="enroll-step-card step-4">
                    <div class="step-number-badge">4</div>
                    <h4 data-cms-key="admissions.step_4_title">{{ $cms['admissions.step_4_title'] ?? 'Fee Assessment' }}</h4>
                    <p data-cms-key="admissions.step_4_desc">{{ $cms['admissions.step_4_desc'] ?? 'Choose your preferred payment scheme (Full Payment or Installment Mode) and settle the required down payment.' }}</p>
                </div>

                {{-- Step 5 --}}
                <div class="enroll-step-card step-5">
                    <div class="step-number-badge">5</div>
                    <h4 data-cms-key="admissions.step_5_title">{{ $cms['admissions.step_5_title'] ?? 'Confirmation' }}</h4>
                    <p data-cms-key="admissions.step_5_desc">{{ $cms['admissions.step_5_desc'] ?? 'Receive your Official Receipt, school kit, Fetcher’s ID, and attend the Parent-Pupil Orientation.' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 5: TUITION & PAYMENT SCHEMES
       ========================================================= --}}
    <section class="section-spacing-alt" id="payment-plans">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Flexible Options for Families</span>
                <h2 class="section-heading">Payment Modes &amp; Schemes</h2>
                <p class="section-subheading">All payments are officially processed and receipted through the CCALCI Business Office under two convenient options.</p>
            </div>

            <div class="payment-plans-grid">
                {{-- Full Payment Mode --}}
                <div class="payment-plan-card highlight">
                    <span class="plan-badge">Discount Eligible</span>
                    <h3 data-cms-key="admissions.plan_cash_title">{{ $cms['admissions.plan_cash_title'] ?? 'Full Payment Plan' }}</h3>
                    <div class="plan-desc" data-cms-key="admissions.plan_cash_desc">
                        {{ $cms['admissions.plan_cash_desc'] ?? 'Settle your child’s total assessment in full on or before the designated schedule to maximize cash discounts on tuition and other fees.' }}
                    </div>
                    <ul class="plan-breakdown-list">
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Down Payment:</strong> Php 5,000.00 for Other School Fees (OSF) upon enrollment (non-refundable, deductible from total assessed fee).</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Early Full Settlement:</strong> Eligible for early-enrollee cash deductions when settled by June 30 or July 30.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Hassle-Free:</strong> Complete peace of mind for the entire school year with no monthly billing notices.</span>
                        </li>
                    </ul>
                </div>

                {{-- Installment Mode --}}
                <div class="payment-plan-card">
                    <span class="plan-badge" style="background: #eff6ff; color: var(--cca-navy); border-color: #bfdbfe;">10 Monthly Terms</span>
                    <h3 data-cms-key="admissions.plan_installment_title">{{ $cms['admissions.plan_installment_title'] ?? 'Installment Plan' }}</h3>
                    <div class="plan-desc" data-cms-key="admissions.plan_installment_desc">
                        {{ $cms['admissions.plan_installment_desc'] ?? 'Spread your child’s tuition and school fees across convenient monthly installments throughout the academic year.' }}
                    </div>
                    <ul class="plan-breakdown-list">
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Down Payment:</strong> Php 5,000.00 for Other School Fees (OSF) upon enrollment (non-refundable, deductible from total assessed fee).</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Monthly Due Date:</strong> Payable every <strong>15th day of the month</strong> starting August 15 through May 15.</span>
                        </li>
                        <li>
                            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            <span><strong>Prompt Payment:</strong> Parents are advised to settle dues on or before the 15th to avoid late payment penalty charges.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="payment-notice-banner">
                <i data-lucide="info" style="width: 24px; height: 24px;"></i>
                <div>
                    <strong>Official Receipt Issuance:</strong> All tuition, registration, and school fee payments must be transacted directly with the Business Office. Official Receipts (OR) are issued for every transaction.
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 6: FINANCIAL ASSISTANCE & DISCOUNTS
       ========================================================= --}}
    <section class="section-spacing" id="discounts">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Assistance &amp; Incentives</span>
                <h2 class="section-heading">Financial Discounts &amp; Privileges</h2>
                <p class="section-subheading">CCALCI provides multiple financial discount schemes to support families, siblings, referrals, and outstanding student-athletes.</p>
            </div>

            <div class="discounts-quad-grid">
                {{-- Early Enrollees --}}
                <div class="discount-card">
                    <div class="discount-icon-box">
                        <i data-lucide="calendar-check" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="admissions.discount_early_title">{{ $cms['admissions.discount_early_title'] ?? 'Early Enrollee Discounts' }}</h4>
                    <p data-cms-key="admissions.discount_early_desc">
                        {{ $cms['admissions.discount_early_desc'] ?? 'Full payment by June 30: Less Php 1,000.00 (OSF & Tuition) or Less Php 500.00 (OSF only). Full payment by July 30: Less Php 500.00 (OSF & Tuition).' }}
                    </p>
                </div>

                {{-- Sibling Discounts --}}
                <div class="discount-card">
                    <div class="discount-icon-box">
                        <i data-lucide="users" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="admissions.discount_sibling_title">{{ $cms['admissions.discount_sibling_title'] ?? 'Sibling Family Discounts' }}</h4>
                    <p data-cms-key="admissions.discount_sibling_desc">
                        {!! nl2br(e($cms['admissions.discount_sibling_desc'] ?? "2nd child enrolled: 20% discount on Tuition Fee (TF).\n3rd child enrolled: 30% discount on Tuition Fee (TF).")) !!}
                    </p>
                </div>

                {{-- Referral Incentive --}}
                <div class="discount-card">
                    <div class="discount-icon-box">
                        <i data-lucide="user-plus" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="admissions.discount_referral_title">{{ $cms['admissions.discount_referral_title'] ?? 'Referral Incentive' }}</h4>
                    <p data-cms-key="admissions.discount_referral_desc">
                        {{ $cms['admissions.discount_referral_desc'] ?? 'Enjoy a Php 200.00 deduction from Other School Fees for every new student successfully enrolled upon your recommendation. Inform the Business Office.' }}
                    </p>
                </div>

                {{-- Special Grants --}}
                <div class="discount-card">
                    <div class="discount-icon-box">
                        <i data-lucide="award" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4 data-cms-key="admissions.discount_special_title">{{ $cms['admissions.discount_special_title'] ?? 'Special Board Grants' }}</h4>
                    <p data-cms-key="admissions.discount_special_desc">
                        {{ $cms['admissions.discount_special_desc'] ?? 'Children of regular employees (max 2) and highly competitive student-athletes may receive special discounts upon evaluation and approval by the School Board.' }}
                    </p>
                </div>
            </div>

            <div class="discount-rule-banner">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 6px;"></i>
                <strong>Important Policy:</strong> Only one (1) financial assistance or discount scheme applies per enrolled child (whichever rate is higher).
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 7: REFUND & WITHDRAWAL POLICY
       ========================================================= --}}
    <section class="section-spacing-alt" id="refund-policy">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Official DepEd &amp; School Guidelines</span>
                <h2 class="section-heading">Refund &amp; Withdrawal Policy</h2>
                <p class="section-subheading">In the event of pupil withdrawal, charges are computed according to official schedule and elapsed calendar days from the opening of classes.</p>
            </div>

            <div class="refund-table-wrap">
                <table class="refund-table">
                    <thead>
                        <tr>
                            <th>Period of Withdrawal</th>
                            <th>Applicable Assessment / Penalty Charge</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Before Start of Classes</strong></td>
                            <td><span class="refund-rate-badge">Php 4,000.00</span> Reservation fee retained as penalty charge</td>
                        </tr>
                        <tr>
                            <td><strong>Within 7 Calendar Days from Start of Classes</strong></td>
                            <td><span class="refund-rate-badge">10% Tuition Due</span> + Php 6,000.00 for Other School Fees</td>
                        </tr>
                        <tr>
                            <td><strong>Beyond 7 to 14 Calendar Days</strong></td>
                            <td><span class="refund-rate-badge">20% Tuition Due</span> + Php 6,000.00 for Other School Fees</td>
                        </tr>
                        <tr>
                            <td><strong>Beyond 14 to 30 Calendar Days</strong></td>
                            <td><span class="refund-rate-badge">50% Tuition Due</span> + Php 6,000.00 for Other School Fees</td>
                        </tr>
                        <tr>
                            <td><strong>Beyond 30 Days Onwards</strong></td>
                            <td><span class="refund-rate-badge" style="background: #fef2f2; color: #dc2626; border-color: #fecaca;">100% Total Assessment</span> Full school year fees are due</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p style="text-align: center; font-size: 0.86rem; color: #64748b; margin-top: 18px;">
                <em>Note on Transferring Out:</em> Official credentials including Form 9 (Report Card) and Form 10 (Permanent Record) are released only upon full settlement of total assessments for the school year.
            </p>
        </div>
    </section>

    {{-- =========================================================
       SECTION 8: CAMPUS SAFETY, PUNCTUALITY & GUIDELINES
       ========================================================= --}}
    <section class="section-spacing" id="campus-guidelines">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Daily Operations &amp; Child Safety</span>
                <h2 class="section-heading">Campus Guidelines for Parents</h2>
                <p class="section-subheading">Ensuring a secure, orderly, and God-honoring environment for every learner throughout the school day.</p>
            </div>

            <div class="safety-quad-grid">
                {{-- 1. Hours --}}
                <div class="safety-card">
                    <div class="safety-icon">
                        <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>School Hours</h4>
                    <p>Premises open at <strong>6:30 AM</strong> and close at <strong>5:30 PM</strong>, Monday through Friday (closed on weekends except for special activities).</p>
                </div>

                {{-- 2. Drop-off & Fetching --}}
                <div class="safety-card">
                    <div class="safety-icon">
                        <i data-lucide="car" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Drop-off &amp; Fetching</h4>
                    <p>Drop-off not earlier than 15 minutes before class; fetch not later than 30 minutes after dismissal. Waiting is in the designated waiting area.</p>
                </div>

                {{-- 3. Fetcher's ID --}}
                <div class="safety-card">
                    <div class="safety-icon">
                        <i data-lucide="id-card" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Fetcher&rsquo;s ID System</h4>
                    <p>Fetcher&rsquo;s IDs are issued at the start of the year and must be presented to the security guard upon picking up students. ID replacement fee is Php 200.00.</p>
                </div>

                {{-- 4. Visitor Protocol --}}
                <div class="safety-card">
                    <div class="safety-icon">
                        <i data-lucide="building" style="width: 22px; height: 22px;"></i>
                    </div>
                    <h4>Visitor Dress Code</h4>
                    <p>Parents transacting on campus must dress properly (refrain from short shorts and sandos). Appointments with faculty are booked 1 day in advance.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 9: LIVE SCHOOL & ADMISSIONS CALENDAR
       ========================================================= --}}
    <section class="section-spacing-alt" id="calendar">
        <div class="container">
            <div class="section-title-wrap">
                <span class="section-eyebrow">Key Dates &amp; Events</span>
                <h2 class="section-heading">School &amp; Admissions Calendar</h2>
                <p class="section-subheading">Stay up to date with official enrollment periods, orientations, monthly theme celebrations, exams, and school activities.</p>
            </div>

            <div class="calendar-container-card">
                <div class="calendar-header-bar">
                    <div class="cal-title-grp">
                        <div class="cal-icon-box">
                            <i data-lucide="calendar" style="width: 20px; height: 20px;"></i>
                        </div>
                        <div>
                            <h4>Official Calendar Schedule</h4>
                            <small>Real-time school activities and important academic dates</small>
                        </div>
                    </div>
                    <a href="{{ route('calendar') }}" class="btn-full-cal">
                        <span>Full Calendar Page</span>
                        <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>

                @if(!empty($cms['admissions.google_calendar_embed']))
                    <div class="ratio ratio-16x9 google-calendar-frame">
                        <iframe src="{{ $cms['admissions.google_calendar_embed'] }}" style="border: 0;" width="100%" height="400" frameborder="0" scrolling="no"></iframe>
                    </div>
                @else
                    <div class="calendar-body-content">
                        <div class="calendar-legend-bar">
                            <span class="legend-badge holiday"><i data-lucide="sun" style="width: 12px; height: 12px;"></i> Holiday</span>
                            <span class="legend-badge exam"><i data-lucide="edit-3" style="width: 12px; height: 12px;"></i> Exams</span>
                            <span class="legend-badge inset"><i data-lucide="users" style="width: 12px; height: 12px;"></i> Orientation / Inset</span>
                            <span class="legend-badge activity"><i data-lucide="star" style="width: 12px; height: 12px;"></i> School Activity</span>
                        </div>

                        <div class="cal-events-scroll">
                            @forelse($groupedEvents ?? [] as $month => $monthEvents)
                                <div class="cal-month-group">
                                    <div class="cal-month-divider">{{ $month }}</div>
                                    <div class="cal-events-list">
                                        @foreach($monthEvents as $event)
                                            <div class="cal-event-item">
                                                <div class="cal-event-date">
                                                    {{ $event->formatted_date_range }}
                                                </div>
                                                <div class="cal-event-details">
                                                    <div class="cal-event-name">{{ $event->title }}</div>
                                                    @if($event->description)
                                                        <div class="cal-event-desc">{{ $event->description }}</div>
                                                    @endif
                                                </div>
                                                <div>
                                                    @if($event->type === 'holiday')
                                                        <span class="legend-badge holiday">Holiday</span>
                                                    @elseif($event->type === 'exam')
                                                        <span class="legend-badge exam">Exam</span>
                                                    @elseif($event->type === 'inset')
                                                        <span class="legend-badge inset">Inset</span>
                                                    @else
                                                        <span class="legend-badge activity">Activity</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted">
                                    <i data-lucide="calendar-x" style="width: 36px; height: 36px; margin-bottom: 10px; color: #94a3b8;"></i>
                                    <p style="margin: 0; font-size: 0.95rem;">No upcoming calendar events currently posted.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- =========================================================
       SECTION 10: CALL TO ACTION
       ========================================================= --}}
    <section class="admissions-cta-section" id="cta">
        <div class="container">
            <div class="admissions-cta-content">
                <h2 data-cms-key="admissions.cta_title">{{ $cms['admissions.cta_title'] ?? 'Begin Your Child’s Journey Today' }}</h2>
                <p data-cms-key="admissions.cta_desc">
                    {{ $cms['admissions.cta_desc'] ?? 'Experience an academic environment where children grow in wisdom, stature, and in favor with God and men. Our admissions team is ready to welcome your family.' }}
                </p>
                <div class="admissions-cta-actions">
                    <a href="{{ route('contact') }}" class="cta-btn-gold">
                        <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
                        <span>Contact Admissions Office</span>
                    </a>
                    <a href="{{ route('handbook') }}" class="cta-btn-outline">
                        <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                        <span>View Student Handbook</span>
                    </a>
                    <a href="{{ route('programs') }}" class="cta-btn-outline">
                        <i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i>
                        <span>Explore Academics</span>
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
        ['id' => 'requirements', 'label' => 'Requirements', 'icon' => 'clipboard-check', 'color' => 'icon-navy'],
        ['id' => 'enrollment-process', 'label' => 'Enrollment Steps', 'icon' => 'list-ordered', 'color' => 'icon-red'],
        ['id' => 'payment-plans', 'label' => 'Tuition & Fees', 'icon' => 'credit-card', 'color' => 'icon-yellow'],
        ['id' => 'discounts', 'label' => 'Discounts & Aid', 'icon' => 'tag', 'color' => 'icon-navy'],
        ['id' => 'campus-guidelines', 'label' => 'Campus Guidelines', 'icon' => 'help-circle', 'color' => 'icon-red'],
    ]
])
@endsection
