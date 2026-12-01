@extends('layouts.app')

@section('title', 'Terms of Use — Christ Centered Academy of Lipa City Inc.')
@section('meta_description', 'Official Terms of Use and Portal Acceptable Use Policy of Christ Centered Academy of Lipa City Inc. (CCALCI) in Lipa City, Batangas. Learn about our portal governance, account security, and acceptable use guidelines.')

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
            'name' => 'Terms of Use',
            'item' => route('terms'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       TERMS OF USE — CCA OFFICIAL BRAND DESIGN SYSTEM
       ========================================================= */
    :root {
        --cca-navy: #143a91;
        --cca-navy-dark: #07095a;
        --cca-gold: #ffde1b;
        --cca-gold-dark: #b8922e;
        --cca-red: #cf0707;
        --cca-bg-soft: #f8fafc;
        --cca-border: #e2e8f0;
        --cca-text-main: #1e293b;
        --cca-text-muted: #64748b;
    }

    .legal-page-wrapper {
        background-color: #ffffff;
        color: var(--cca-text-main);
        overflow-x: hidden;
    }

    /* ── 1. CCA Canonical Page Hero ── */
    .page-hero {
        min-height: 440px;
        padding-top: calc(var(--navbar-height, 76px) + 20px);
        padding-bottom: 50px;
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
            linear-gradient(90deg, #ffffff 0%, #ffffff 32%, rgba(255,255,255,0.88) 48%, rgba(20,58,145,0.35) 70%, rgba(20,58,145,0.75) 100%),
            linear-gradient(180deg, rgba(255,255,255,0) 40%, rgba(255,255,255,0.9) 100%),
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
        height: 120px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23ffde1b' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 2;
    }

    .hero-wave-red {
        height: 95px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23e0130d' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 3;
    }

    .hero-wave-blue {
        height: 72px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath fill='%23143a91' d='M0 100 C 500 100, 600 0, 1000 0 L 1000 100 L 0 100 Z'/%3E%3C/svg%3E");
        z-index: 4;
    }

    .hero-content-page {
        position: relative;
        z-index: 5;
        max-width: 840px;
        padding: 30px 0 20px;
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
        transition: color 0.2s ease;
    }
    .hero-content-page .breadcrumb a:hover {
        color: var(--cca-red);
        text-decoration: underline;
    }
    .hero-content-page .breadcrumb span.separator {
        color: #94a3b8;
    }
    .hero-content-page .breadcrumb span.current {
        color: var(--cca-gold-dark);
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
        margin-bottom: 16px;
    }
    .hero-badge-ring {
        padding: 2px;
        border-radius: 9999px;
        background: conic-gradient(from var(--glow-angle, 0deg), #cf0707 0%, #ffde1b 33.3%, #143a91 66.6%, #cf0707 100%);
        animation: ccaSpinAngle 4s linear infinite;
        box-shadow: 0 0 16px rgba(255, 222, 27, 0.35);
    }
    @keyframes ccaSpinAngle {
        0% { --glow-angle: 0deg; }
        100% { --glow-angle: 360deg; }
    }
    .hero-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        color: #07095a;
        padding: 5px 16px;
        border-radius: 9999px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.78rem;
        font-weight: 900;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .hero-badge-pill span.dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #cf0707;
        box-shadow: 0 0 6px #cf0707;
    }

    .hero-content-page h1 {
        color: #07095a;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(2.4rem, 4.5vw, 3.4rem);
        line-height: 1.1;
        letter-spacing: -0.025em;
        margin: 0 0 14px;
        font-weight: 900;
    }

    .hero-tagline-quote {
        display: inline-block;
        color: #cf0707;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.05rem, 1.5vw, 1.25rem);
        font-weight: 800;
        margin-bottom: 14px;
        border-left: 4px solid #ffde1b;
        padding-left: 12px;
    }

    .hero-content-page p {
        color: #334155;
        font-size: clamp(0.95rem, 1.3vw, 1.05rem);
        line-height: 1.65;
        margin: 0 0 18px;
        max-width: 760px;
    }

    .hero-meta-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.25rem;
        font-size: 0.84rem;
        font-weight: 700;
        color: #475569;
    }
    .hero-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* ── 2. Legal Body Section ── */
    .legal-body-section {
        background-color: var(--cca-bg-soft);
        padding: 48px 0 84px;
        border-top: 1px solid var(--cca-border);
    }

    .legal-container {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 2.25rem;
        align-items: start;
    }

    /* ── Sticky Sidebar TOC ── */
    .legal-sidebar {
        position: sticky;
        top: 96px;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        padding: 1.5rem;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
    }
    .toc-title {
        font-family: 'Outfit', sans-serif;
        font-size: 0.92rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .toc-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .toc-link {
        display: block;
        padding: 7px 10px;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        transition: all 0.2s ease;
        line-height: 1.35;
    }
    .toc-link:hover {
        background: #eff6ff;
        color: var(--cca-navy);
        padding-left: 14px;
    }

    /* ── Document Body Paper ── */
    .legal-paper {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid var(--cca-border);
        padding: clamp(1.75rem, 4vw, 3.25rem);
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.04);
    }

    .legal-section {
        margin-bottom: 2.75rem;
        scroll-margin-top: 110px;
    }
    .legal-section:last-child {
        margin-bottom: 0;
    }
    .legal-section-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1rem;
        padding-bottom: 0.6rem;
        border-bottom: 1.5px solid #f1f5f9;
    }
    .section-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #eff6ff;
        color: var(--cca-navy);
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .section-title {
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
        margin: 0;
    }

    .legal-p {
        font-size: 0.95rem;
        line-height: 1.7;
        color: #334155;
        margin-bottom: 1rem;
    }
    .legal-ul {
        margin: 0 0 1.25rem 1.25rem;
        padding: 0;
        color: #334155;
    }
    .legal-ul li {
        font-size: 0.93rem;
        line-height: 1.65;
        margin-bottom: 0.5rem;
    }

    .callout-box {
        background: #f8fafc;
        border-left: 4px solid var(--cca-navy);
        border-radius: 0 12px 12px 0;
        padding: 1.15rem 1.35rem;
        margin: 1.25rem 0;
    }
    .callout-box.warning {
        background: #fffbeb;
        border-left-color: #f59e0b;
    }
    .callout-box.danger {
        background: #fef2f2;
        border-left-color: var(--cca-red);
    }
    .callout-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
        margin-bottom: 0.35rem;
    }
    .callout-box.danger .callout-title {
        color: #991b1b;
    }
    .callout-desc {
        font-size: 0.88rem;
        line-height: 1.6;
        color: #475569;
        margin: 0;
    }

    .contact-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
        margin-top: 1.25rem;
    }
    .contact-item-card {
        background: #f8fafc;
        border: 1px solid var(--cca-border);
        border-radius: 12px;
        padding: 1rem;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .contact-item-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #eff6ff;
        color: var(--cca-navy);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .contact-item-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.04em;
        margin-bottom: 2px;
    }
    .contact-item-value {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
        word-break: break-word;
    }

    /* ── Responsive Viewports ── */
    @media (max-width: 991px) {
        .page-hero {
            padding-top: 80px;
            min-height: auto;
        }
        .hero-collage {
            opacity: 0.25;
        }
        .hero-wave {
            left: 0;
        }
        .hero-content-page {
            padding: 30px 16px 40px;
        }
        .legal-container {
            grid-template-columns: 1fr;
        }
        .legal-sidebar {
            display: none;
        }
    }
</style>

<div class="legal-page-wrapper">
    {{-- ── 1. Canonical Page Hero ── --}}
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
                    <span class="current">Terms of Use</span>
                </nav>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span>Institutional Governance &amp; Acceptable Use</span>
                        </div>
                    </div>
                </div>
                <h1>Terms of Use</h1>
                <div class="hero-tagline-quote">
                    &ldquo;Acceptable Use &amp; Institutional Governance Policy&rdquo;
                </div>
                <p>
                    Please review these Terms of Use governing access to the official website and portals of Christ-Centered Academy of Lipa City Inc. By accessing our services, you agree to comply with school policies and applicable laws of the Philippines.
                </p>
                <div class="hero-meta-strip">
                    <span class="hero-meta-item">
                        <i data-lucide="school" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>Christ-Centered Academy of Lipa City Inc.</span>
                    </span>
                    <span class="hero-meta-item">
                        <i data-lucide="calendar" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>Effective: S.Y. 2026–2027</span>
                    </span>
                    <span class="hero-meta-item">
                        <i data-lucide="scale" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>R.A. 8792 &amp; R.A. 10175 Compliant</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- ── 2. Legal Body Section ── --}}
    <section class="legal-body-section">
        <div class="container">
            <div class="legal-container">
                {{-- Sticky Navigation Sidebar --}}
                <aside class="legal-sidebar">
                    <div class="toc-title">
                        <i data-lucide="list" style="width: 16px; height: 16px;"></i>
                        <span>Contents</span>
                    </div>
                    <ul class="toc-list">
                        <li><a href="#sec-1" class="toc-link">1. Acceptance of Terms</a></li>
                        <li><a href="#sec-2" class="toc-link">2. Institutional Scope</a></li>
                        <li><a href="#sec-3" class="toc-link">3. Portal Accounts & Security</a></li>
                        <li><a href="#sec-4" class="toc-link">4. Acceptable Use Policy</a></li>
                        <li><a href="#sec-5" class="toc-link">5. Grade Confidentiality & Anti-Leak</a></li>
                        <li><a href="#sec-6" class="toc-link">6. Tuition & Financial Policies</a></li>
                        <li><a href="#sec-7" class="toc-link">7. Intellectual Property</a></li>
                        <li><a href="#sec-8" class="toc-link">8. System Availability & Changes</a></li>
                        <li><a href="#sec-9" class="toc-link">9. Account Revocation</a></li>
                        <li><a href="#sec-10" class="toc-link">10. Governing Law & Jurisdiction</a></li>
                        <li><a href="#sec-11" class="toc-link">11. Inquiries & Administration</a></li>
                    </ul>
                </aside>

                {{-- Legal Text Paper --}}
                <main class="legal-paper">
                    {{-- Section 1 --}}
                    <section id="sec-1" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">01</span>
                            <h2 class="section-title">Acceptance of Terms</h2>
                        </div>
                        <p class="legal-p">
                            Welcome to <strong>Christ-Centered Academy of Lipa City Inc.</strong> (&ldquo;CCA&rdquo;, &ldquo;the School&rdquo;, &ldquo;we&rdquo;, &ldquo;our&rdquo;, or &ldquo;us&rdquo;). These Terms of Use constitute a legally binding agreement between you (&ldquo;User&rdquo;, &ldquo;Student&rdquo;, &ldquo;Parent/Guardian&rdquo;, &ldquo;Faculty/Staff&rdquo;, or &ldquo;Visitor&rdquo;) and Christ-Centered Academy regarding your access to and use of our official website, digital admissions platform, Student Information System (SIS), and portal services (Admin, Teacher, Student, and Parent Portals).
                        </p>
                        <p class="legal-p">
                            By accessing, browsing, registering for, or signing into any part of our digital platform, you acknowledge that you have read, understood, and agree to be bound by these Terms of Use, our <a href="{{ route('privacy') }}" style="color: var(--cca-navy); font-weight: 700;">Privacy Notice</a>, and the provisions of the official CCA Student and Parent Handbook. If you do not agree with these Terms, you must immediately discontinue use of all CCA digital platforms.
                        </p>
                    </section>

                    {{-- Section 2 --}}
                    <section id="sec-2" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">02</span>
                            <h2 class="section-title">Institutional Scope & Educational Purpose</h2>
                        </div>
                        <p class="legal-p">
                            Christ-Centered Academy of Lipa City Inc. is a recognized private Christian educational institution located in Inosluban, Lipa City, Batangas, providing holistic, values-driven basic education from <strong>Kindergarten to Grade 6</strong> in compliance with Department of Education (DepEd) standards.
                        </p>
                        <p class="legal-p">
                            All digital services, tools, gradebooks, attendance monitors, and messaging channels provided on this platform are maintained strictly for educational administration, instructional delivery, student safety, and authorized home-school collaboration.
                        </p>
                    </section>

                    {{-- Section 3 --}}
                    <section id="sec-3" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">03</span>
                            <h2 class="section-title">Portal Account Issuance & Security Responsibilities</h2>
                        </div>
                        <p class="legal-p">
                            CCA operates role-restricted portals tailored to specific stakeholders:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Administrative Portal</strong>: Restricted to authorized school administrators, registrars, and finance personnel.</li>
                            <li><strong>Teacher Portal</strong>: Restricted to currently employed faculty members for class management, grading, and attendance logging.</li>
                            <li><strong>Student Portal</strong>: Issued exclusively to currently enrolled pupils for academic schedule viewing, assignment submissions, and progress monitoring.</li>
                            <li><strong>Parent / Guardian Portal</strong>: Issued to verified parents or legal guardians for quarterly progress review, attendance verification, tuition statement inspection, and school feedback.</li>
                        </ul>
                        <div class="callout-box">
                            <div class="callout-title">
                                <i data-lucide="key" style="width: 16px; height: 16px; color: var(--cca-navy);"></i>
                                <span>Credential Safeguarding Obligation</span>
                            </div>
                            <p class="callout-desc">
                                Official accounts are generated and issued exclusively through the <strong>CCA Registrar&rsquo;s Office</strong>. Users are strictly responsible for maintaining the confidentiality of their passwords, WebAuthn biometrics, or passkey credentials. Sharing credentials with third parties or attempting to sign in using another individual&rsquo;s identity is strictly prohibited.
                            </p>
                        </div>
                        <p class="legal-p">
                            You agree to immediately notify the CCA IT Administrator or Registrar if you suspect any unauthorized access, loss, or compromise of your login credentials. CCA is not liable for damages arising from a user&rsquo;s failure to secure their access credentials.
                        </p>
                    </section>

                    {{-- Section 4 --}}
                    <section id="sec-4" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">04</span>
                            <h2 class="section-title">Acceptable Use Policy (AUP) & Prohibited Conduct</h2>
                        </div>
                        <p class="legal-p">
                            In using CCA systems, you agree to conduct yourself in accordance with Christian principles, the CCA Handbook, and Philippine cyber statutes (Republic Act No. 10175). You expressly agree <strong>NOT</strong> to:
                        </p>
                        <ul class="legal-ul">
                            <li>Probe, scan, or test the vulnerability of the system, network, or authentication guards without express written authorization from the school administration.</li>
                            <li>Bypass, defeat, or manipulate object-level authorization (IDOR), role-based middleware, or anti-enumeration controls to view records belonging to other learners or parents.</li>
                            <li>Introduce viruses, malware, trojans, worms, or any code intended to disrupt or damage school servers or database integrity.</li>
                            <li>Employ automated scrapers, web crawlers, bot harnesses, or data harvesting utilities on portal endpoints or grade books.</li>
                            <li>Post, transmit, or submit profane, defamatory, harassing, or sexually explicit content through the feedback, messaging, or chatbot facilities.</li>
                            <li>Impersonate any student, teacher, registrar, or school administrator.</li>
                        </ul>
                    </section>

                    {{-- Section 5 --}}
                    <section id="sec-5" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">05</span>
                            <h2 class="section-title">Confidentiality of Academic Records & Anti-Leak Policy</h2>
                        </div>
                        <div class="callout-box danger">
                            <div class="callout-title">
                                <i data-lucide="shield-alert" style="width: 18px; height: 18px; color: var(--cca-red);"></i>
                                <span>Strict Protection of Minor Learner Records (R.A. 10173 & DepEd DO 40, s. 2012)</span>
                            </div>
                            <p class="callout-desc">
                                Under Republic Act No. 10173 (Data Privacy Act of 2012) and the DepEd Child Protection Policy, academic evaluations, quarterly grades (SF9 Form 138), learner reference numbers (LRN), and disciplinary notations of minor pupils are classified as confidential educational records.
                            </p>
                        </div>
                        <p class="legal-p">
                            Users of the Student and Parent Portals acknowledge that grade cards and academic records are displayed for private parental guidance and student development. You expressly agree:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Prohibition of Social Media Leakage</strong>: Not to publish, broadcast, distribute, or publicly post screenshots, screen recordings, or photos of official school grade evaluations on social media platforms (Facebook, Instagram, TikTok, X/Twitter, YouTube) or public messaging channels.</li>
                            <li><strong>Prohibition of Screen Capture Bypasses</strong>: Not to circumvent focus-loss protection curtains, blur filters, or screenshot defense mechanisms deployed on the grade card viewer.</li>
                            <li><strong>Respect for Peer Dignity</strong>: Not to solicit, disclose, or compare other students&rsquo; academic evaluations without statutory parental authority.</li>
                        </ul>
                        <p class="legal-p">
                            Any willful violation of this section constitutes a breach of school discipline and will subject the offender to sanctions under the CCA Student Handbook and applicable privacy laws.
                        </p>
                    </section>

                    {{-- Section 6 --}}
                    <section id="sec-6" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">06</span>
                            <h2 class="section-title">Tuition, Fees & Financial Regulations</h2>
                        </div>
                        <p class="legal-p">
                            Tuition schedules, miscellaneous fees, and payment installment plans displayed within the Parent and Admin Portals reflect official rates approved by the CCA Board of Trustees:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Official Receipts</strong>: All payment transactions recorded in the portal are officially documented with an Official Receipt (OR) issued by the CCA Cashier/Finance Office.</li>
                            <li><strong>Payment Schedules</strong>: Parents and guardians agree to settle installment balances in accordance with the enrolled payment plan (Cash/Annual, Semi-Annual, Quarterly, or Monthly).</li>
                            <li><strong>Financial Clearances</strong>: Release of official DepEd Form 137 / 138, diplomas, certificates of good moral character, and enrollment renewal require complete financial settlement in accordance with school policy.</li>
                        </ul>
                    </section>

                    {{-- Section 7 --}}
                    <section id="sec-7" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">07</span>
                            <h2 class="section-title">Intellectual Property Rights</h2>
                        </div>
                        <p class="legal-p">
                            The official CCA seal, school insignia, acronym &ldquo;CCALCI&rdquo;, website design, software architecture, stylesheets, logos, and proprietary curriculum materials are protected under Intellectual Property laws of the Philippines. You may not reproduce, copy, distribute, modify, or create derivative works from school digital assets without prior written consent from Christ-Centered Academy of Lipa City Inc.
                        </p>
                    </section>

                    {{-- Section 8 --}}
                    <section id="sec-8" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">08</span>
                            <h2 class="section-title">System Availability & Service Modifications</h2>
                        </div>
                        <p class="legal-p">
                            CCA strives to maintain continuous, high-availability service for all portal users. However, services may be temporarily interrupted for scheduled maintenance, database optimization, software updates, or emergency server repairs. CCA reserves the right to modify, upgrade, or deprecate system features to enhance security or comply with DepEd directives.
                        </p>
                    </section>

                    {{-- Section 9 --}}
                    <section id="sec-9" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">09</span>
                            <h2 class="section-title">Account Suspension & Revocation</h2>
                        </div>
                        <p class="legal-p">
                            CCA reserves the unilateral right to suspend, terminate, or restrict portal access without prior notice under any of the following circumstances:
                        </p>
                        <ul class="legal-ul">
                            <li>Student graduation, official transfer, or withdrawal of enrollment.</li>
                            <li>Faculty resignation, termination, or conclusion of academic contract.</li>
                            <li>Material violation of these Terms of Use, the Acceptable Use Policy, or the CCA Student Handbook.</li>
                            <li>Compromise of credentials, detected malicious network traffic, or suspected cybersecurity incidents.</li>
                        </ul>
                    </section>

                    {{-- Section 10 --}}
                    <section id="sec-10" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">10</span>
                            <h2 class="section-title">Governing Law & Legal Jurisdiction</h2>
                        </div>
                        <p class="legal-p">
                            These Terms of Use shall be governed by, construed, and enforced in accordance with the laws of the <strong>Republic of the Philippines</strong>, including Republic Act No. 8792 (Electronic Commerce Act of 2000), Republic Act No. 10173 (Data Privacy Act of 2012), and Republic Act No. 10175 (Cybercrime Prevention Act of 2012).
                        </p>
                        <p class="legal-p">
                            Any dispute, controversy, or claim arising out of or relating to these Terms or portal access that cannot be resolved amicably through school administrative processes shall be brought exclusively before the proper courts of competent jurisdiction in <strong>Lipa City, Batangas, Philippines</strong>.
                        </p>
                    </section>

                    {{-- Section 11 --}}
                    <section id="sec-11" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">11</span>
                            <h2 class="section-title">Administrative Contacts & Inquiries</h2>
                        </div>
                        <p class="legal-p">
                            For inquiries, clarifications regarding these Terms of Use, or technical assistance with your portal credentials, please reach out to the school administration:
                        </p>
                        <div class="contact-card-grid">
                            <div class="contact-item-card">
                                <div class="contact-item-icon">
                                    <i data-lucide="map-pin" style="width: 18px; height: 18px;"></i>
                                </div>
                                <div>
                                    <div class="contact-item-label">Campus Address</div>
                                    <div class="contact-item-value">Purok 1, Inosluban, Lipa City, Batangas 4217</div>
                                </div>
                            </div>
                            <div class="contact-item-card">
                                <div class="contact-item-icon">
                                    <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
                                </div>
                                <div>
                                    <div class="contact-item-label">Registrar Hotline</div>
                                    <div class="contact-item-value">(043) 404-9927</div>
                                </div>
                            </div>
                            <div class="contact-item-card">
                                <div class="contact-item-icon">
                                    <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                                </div>
                                <div>
                                    <div class="contact-item-label">Official Email</div>
                                    <div class="contact-item-value">ccalipainc@gmail.com</div>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </section>
</div>
@endsection
