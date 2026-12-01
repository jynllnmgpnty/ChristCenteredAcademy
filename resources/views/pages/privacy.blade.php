@extends('layouts.app')

@section('title', 'Privacy Notice — Christ Centered Academy of Lipa City Inc.')
@section('meta_description', 'Official Privacy Notice of Christ Centered Academy of Lipa City Inc. (CCALCI) in compliance with Republic Act No. 10173 (Data Privacy Act of 2012) and the DepEd Child Protection Policy. Learn how we safeguard student and parent information.')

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
            'name' => 'Privacy Notice',
            'item' => route('privacy'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    /* =========================================================
       PRIVACY NOTICE — CCA OFFICIAL BRAND DESIGN SYSTEM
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
    .callout-box.success {
        background: #f0fdf4;
        border-left-color: #16a34a;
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
    .callout-desc {
        font-size: 0.88rem;
        line-height: 1.6;
        color: #475569;
        margin: 0;
    }

    .data-table-wrapper {
        overflow-x: auto;
        margin: 1.25rem 0;
        border: 1px solid var(--cca-border);
        border-radius: 12px;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }
    .data-table th {
        background: #eff6ff;
        color: var(--cca-navy-dark);
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--cca-border);
    }
    .data-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        vertical-align: top;
        line-height: 1.55;
    }
    .data-table tr:last-child td {
        border-bottom: none;
    }

    .dpo-card {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1.5px solid #bfdbfe;
        border-radius: 16px;
        padding: 1.5rem;
        margin-top: 1.5rem;
    }
    .dpo-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1rem;
    }
    .dpo-avatar {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: var(--cca-navy);
        color: var(--cca-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dpo-title h4 {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--cca-navy-dark);
    }
    .dpo-title p {
        margin: 2px 0 0;
        font-size: 0.82rem;
        color: #64748b;
    }
    .dpo-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    .dpo-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.85rem;
    }
    .dpo-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.05em;
        margin-bottom: 2px;
    }
    .dpo-val {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--cca-navy-dark);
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
                    <span class="current">Privacy Notice</span>
                </nav>
                <div class="hero-badge-outer">
                    <div class="hero-badge-ring">
                        <div class="hero-badge-pill">
                            <span class="dot"></span>
                            <span>Republic Act No. 10173 &amp; Child Protection</span>
                        </div>
                    </div>
                </div>
                <h1>Privacy Notice</h1>
                <div class="hero-tagline-quote">
                    &ldquo;Notice of Privacy Practices &amp; Data Subject Rights&rdquo;
                </div>
                <p>
                    Christ-Centered Academy of Lipa City Inc. is deeply committed to protecting the privacy, confidentiality, and digital safety of our pupils, parents, and school personnel in full compliance with the Philippine Data Privacy Act of 2012.
                </p>
                <div class="hero-meta-strip">
                    <span class="hero-meta-item">
                        <i data-lucide="shield-check" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>Personal Information Controller (PIC)</span>
                    </span>
                    <span class="hero-meta-item">
                        <i data-lucide="calendar" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>Effective: S.Y. 2026–2027</span>
                    </span>
                    <span class="hero-meta-item">
                        <i data-lucide="file-check" style="width: 15px; height: 15px; color: #cf0707;"></i>
                        <span>National Privacy Commission (NPC) Aligned</span>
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
                        <li><a href="#sec-1" class="toc-link">1. Institutional Commitment</a></li>
                        <li><a href="#sec-2" class="toc-link">2. Controller Identity (PIC)</a></li>
                        <li><a href="#sec-3" class="toc-link">3. Information We Collect</a></li>
                        <li><a href="#sec-4" class="toc-link">4. Purpose of Processing</a></li>
                        <li><a href="#sec-5" class="toc-link">5. Minor Student Protection</a></li>
                        <li><a href="#sec-6" class="toc-link">6. Data Sharing & DepEd</a></li>
                        <li><a href="#sec-7" class="toc-link">7. Security Safeguards</a></li>
                        <li><a href="#sec-8" class="toc-link">8. Data Retention & Archival</a></li>
                        <li><a href="#sec-9" class="toc-link">9. Your Rights as Data Subject</a></li>
                        <li><a href="#sec-10" class="toc-link">10. DPO Contact Information</a></li>
                    </ul>
                </aside>

                {{-- Legal Text Paper --}}
                <main class="legal-paper">
                    {{-- Section 1 --}}
                    <section id="sec-1" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">01</span>
                            <h2 class="section-title">Institutional Commitment & Statutory Framework</h2>
                        </div>
                        <p class="legal-p">
                            <strong>Christ-Centered Academy of Lipa City Inc.</strong> (&ldquo;CCA&rdquo;, &ldquo;we&rdquo;, &ldquo;us&rdquo;) recognizes its statutory and moral responsibility under <strong>Republic Act No. 10173</strong>, otherwise known as the <em>Data Privacy Act of 2012 (DPA)</em>, its Implementing Rules and Regulations (IRR), applicable issuances of the National Privacy Commission (NPC), and the Department of Education (DepEd) Child Protection Policy (DepEd Order No. 40, s. 2012).
                        </p>
                        <p class="legal-p">
                            As an educational community, we process personal information with the utmost integrity, transparency, and proportionality, ensuring that the personal, academic, and financial records of our learners, parents, and faculty are shielded against unlawful processing, unauthorized disclosure, and identity theft.
                        </p>
                    </section>

                    {{-- Section 2 --}}
                    <section id="sec-2" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">02</span>
                            <h2 class="section-title">Personal Information Controller (PIC)</h2>
                        </div>
                        <p class="legal-p">
                            Under the Data Privacy Act, Christ-Centered Academy of Lipa City Inc. is the <strong>Personal Information Controller (PIC)</strong> responsible for determining the purposes and means of processing personal and sensitive personal information collected through our official website, admissions forms, Student Information System (SIS), and portal platforms.
                        </p>
                        <div class="callout-box success">
                            <div class="callout-title">
                                <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #16a34a;"></i>
                                <span>Institutional Accountability</span>
                            </div>
                            <p class="callout-desc">
                                Our administrative and academic systems operate under strict role-based access protocols. All staff members authorized to handle personal data are bound by formal confidentiality undertakings and continuous training in Philippine data privacy compliance.
                            </p>
                        </div>
                    </section>

                    {{-- Section 3 --}}
                    <section id="sec-3" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">03</span>
                            <h2 class="section-title">Information We Collect</h2>
                        </div>
                        <p class="legal-p">
                            To deliver quality Christian education, conduct academic assessments, and administer school affairs, we collect the following categories of personal and sensitive personal information:
                        </p>

                        <div class="data-table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width: 25%;">Category</th>
                                        <th style="width: 45%;">Data Elements Collected</th>
                                        <th style="width: 30%;">Collection Method</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Learner Personal & Sensitive Data</strong></td>
                                        <td>Full legal name, Learner Reference Number (LRN), date of birth, age, sex/gender, nationality, home address, religion, health/allergy alerts, quarterly grades, SF9 Form 138/137 data, attendance logs, and disciplinary notes.</td>
                                        <td>Enrollment forms, DepEd Form 137/138 submission, Teacher Gradebooks, and daily attendance logs.</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Parent & Guardian Information</strong></td>
                                        <td>Full names of parents/legal guardians, relationship to pupil, residential address, telephone and mobile numbers, email address, occupation, and government IDs presented for enrollment verification.</td>
                                        <td>Admissions application, Registration Hub, and parent portal profile verification.</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tuition & Billing Records</strong></td>
                                        <td>Official Receipt (OR) numbers, billing transactions, fee breakdowns, payment installment records, remaining balance, and cashier assessment slips.</td>
                                        <td>Finance & cashier transaction encoding in the Admin Portal.</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Portal Technical & Access Logs</strong></td>
                                        <td>User account identifiers, hashed authentication tokens, WebAuthn/Passkey public credential IDs, IP addresses, browser user-agents, login audit trails, and session timestamps.</td>
                                        <td>Automated portal authentication and security audit middleware.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Section 4 --}}
                    <section id="sec-4" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">04</span>
                            <h2 class="section-title">Purpose & Lawful Basis of Processing</h2>
                        </div>
                        <p class="legal-p">
                            We process personal data strictly under lawful bases provided in Sections 12 and 13 of the Data Privacy Act of 2012, including: (a) compliance with legal obligations to the Department of Education; (b) contractual performance of educational instruction; and (c) explicit consent granted by parents/legal guardians upon enrollment.
                        </p>
                        <p class="legal-p">Specifically, your data is processed to:</p>
                        <ul class="legal-ul">
                            <li>Evaluate admissions and enroll pupils in Kindergarten through Grade 6.</li>
                            <li>Compute, record, and generate quarterly report cards (DepEd SF9 Form 138) and permanent cumulative records (SF10 / Form 137).</li>
                            <li>Maintain daily attendance records and alert parents regarding student presence or absence.</li>
                            <li>Issue official tuition assessments, billings, and cash receipts.</li>
                            <li>Facilitate home-school communication regarding academic progress, extracurricular events, and school emergencies.</li>
                            <li>Uphold system security, prevent identity fraud, and log administrative changes to student records.</li>
                        </ul>
                    </section>

                    {{-- Section 5 --}}
                    <section id="sec-5" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">05</span>
                            <h2 class="section-title">Special Protection for Minor Learners & Anti-Leak Policy</h2>
                        </div>
                        <div class="callout-box danger">
                            <div class="callout-title">
                                <i data-lucide="shield-alert" style="width: 18px; height: 18px; color: var(--cca-red);"></i>
                                <span>DepEd Child Protection Policy (DepEd Order No. 40, s. 2012)</span>
                            </div>
                            <p class="callout-desc">
                                Because Christ-Centered Academy serves minor elementary school children (Kindergarten to Grade 6), we enforce elevated safeguards to shield young minds from cyber exposure, peer stigmatization, and unauthorized data exploitation.
                            </p>
                        </div>
                        <p class="legal-p">
                            <strong>Mandatory Parental Consent:</strong> All digital profiles and processing activities relating to minor learners require the verifiable consent of their parent or legal guardian.
                        </p>
                        <p class="legal-p">
                            <strong>Strict Prohibition of Social Media Sharing of Report Cards:</strong> Parents, students, and faculty are legally and institutionally bound <em>NOT</em> to post, broadcast, or republish quarterly grade cards, SF9 evaluations, teacher remarks, or peer ratings on social media networks (such as Facebook, TikTok, Instagram, or X). Minor student evaluations contain sensitive personal information that must remain within the confidential home-school boundary.
                        </p>
                        <p class="legal-p">
                            To reinforce this obligation, CCA employs an automated <strong>screen capture shield</strong> on the grade card viewer, disabling clipboard captures and applying blur curtains when the browser window loses focus.
                        </p>
                    </section>

                    {{-- Section 6 --}}
                    <section id="sec-6" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">06</span>
                            <h2 class="section-title">Data Sharing & Regulatory Disclosures</h2>
                        </div>
                        <p class="legal-p">
                            Christ-Centered Academy does not sell, rent, lease, or monetize personal information. Data sharing is strictly restricted to lawful authorities:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Department of Education (DepEd)</strong>: Submissions to the Learner Information System (LIS), Basic Education Information System (EBEIS), Division of Lipa City, and Regional Office IV-A CALABARZON in compliance with statutory education reporting mandates.</li>
                            <li><strong>Law Enforcement & Judicial Authorities</strong>: Disclosures required by valid court orders, subpoenas, or statutory law enforcement directives.</li>
                            <li><strong>Third-Party System Processors</strong>: Secure cloud hosting and managed database infrastructure (Render and Supabase) operating under strict data processing agreements with industry-standard encryption and server hardening.</li>
                        </ul>
                    </section>

                    {{-- Section 7 --}}
                    <section id="sec-7" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">07</span>
                            <h2 class="section-title">Technical, Organizational & Physical Safeguards</h2>
                        </div>
                        <p class="legal-p">
                            CCA implements multi-layered security controls to protect digital records from unauthorized destruction, alteration, or disclosure:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Cryptographic Encryption</strong>: All web and portal traffic is encrypted in transit via 256-bit TLS/HTTPS certificates. Passwords are irreversibly hashed using `bcrypt`.</li>
                            <li><strong>Zero-Trust Authorization & Anti-IDOR</strong>: Controller queries are strictly scoped to the authenticated user&rsquo;s graph (e.g. parents can only access verified children linked to their account).</li>
                            <li><strong>Portal Isolation & Anti-Enumeration</strong>: Portal authentication requires matching user roles; unauthorized portal access attempts are immediately invalidated with generic responses to prevent username harvesting.</li>
                            <li><strong>Immutable Audit Logging</strong>: Grade modifications, fee postings, user password resets, and administrative overrides are permanently recorded in a secured database audit log.</li>
                            <li><strong>Physical Campus Security</strong>: Physical permanent records (Form 137 / 138) are stored in fire-resistant, locked registrar cabinets accessible solely by the Registrar.</li>
                        </ul>
                    </section>

                    {{-- Section 8 --}}
                    <section id="sec-8" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">08</span>
                            <h2 class="section-title">Data Retention & Archival Disposal</h2>
                        </div>
                        <p class="legal-p">
                            We retain student personal information in compliance with DepEd records management policies and the National Archives of the Philippines Act (Republic Act No. 9470):
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Academic Permanent Records (SF10 / Form 137)</strong>: Retained permanently in the school archives for future transcript verification, DepEd graduation clearance, and alumni certification.</li>
                            <li><strong>Quarterly Examinations & Temporary Logs</strong>: Retained for the duration of the school year plus one academic year following clearance.</li>
                            <li><strong>Portal Web Session & System Logs</strong>: Retained for twelve (12) months for security monitoring and audit investigations, after which they are purged.</li>
                        </ul>
                    </section>

                    {{-- Section 9 --}}
                    <section id="sec-9" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">09</span>
                            <h2 class="section-title">Your Rights as a Data Subject</h2>
                        </div>
                        <p class="legal-p">
                            Under Section 16 of Republic Act No. 10173, as a parent, student (represented by parent/guardian), or stakeholder, you have the following rights:
                        </p>
                        <ul class="legal-ul">
                            <li><strong>Right to be Informed</strong>: You have the right to know whether personal data pertaining to you or your child is being processed.</li>
                            <li><strong>Right to Access</strong>: You may inspect and request copies of your child&rsquo;s academic evaluations and personal data stored in school systems.</li>
                            <li><strong>Right to Rectification</strong>: You may dispute any inaccuracy in your records and request prompt correction by the Registrar.</li>
                            <li><strong>Right to Erasure or Blocking</strong>: You may request the suspension, withdrawal, or removal of data if it is processed unlawfully, subject to statutory DepEd record-keeping requirements.</li>
                            <li><strong>Right to Data Portability</strong>: You may request an electronic copy of your records in a structured, commonly used format when transferring to another school.</li>
                            <li><strong>Right to File a Complaint</strong>: You have the right to file a complaint before the National Privacy Commission (NPC) if your privacy rights have been violated.</li>
                        </ul>
                    </section>

                    {{-- Section 10 --}}
                    <section id="sec-10" class="legal-section">
                        <div class="legal-section-header">
                            <span class="section-num">10</span>
                            <h2 class="section-title">Data Protection Officer (DPO) Contact Information</h2>
                        </div>
                        <p class="legal-p">
                            If you have questions, concerns, or requests regarding this Privacy Notice or wish to exercise your data privacy rights, please contact our designated Data Protection Officer:
                        </p>

                        <div class="dpo-card">
                            <div class="dpo-header">
                                <div class="dpo-avatar">
                                    <i data-lucide="shield-check" style="width: 26px; height: 26px;"></i>
                                </div>
                                <div class="dpo-title">
                                    <h4>Office of the Data Protection Officer</h4>
                                    <p>Christ-Centered Academy of Lipa City Inc.</p>
                                </div>
                            </div>
                            <div class="dpo-grid">
                                <div class="dpo-item">
                                    <div class="dpo-label">Campus Address</div>
                                    <div class="dpo-val">Purok 1, Inosluban, Lipa City, Batangas 4217</div>
                                </div>
                                <div class="dpo-item">
                                    <div class="dpo-label">Telephone Contact</div>
                                    <div class="dpo-val">(043) 404-9927</div>
                                </div>
                                <div class="dpo-item">
                                    <div class="dpo-label">Dedicated Email</div>
                                    <div class="dpo-val">ccalipainc@gmail.com</div>
                                </div>
                                <div class="dpo-item">
                                    <div class="dpo-label">Supervisory Authority</div>
                                    <div class="dpo-val">National Privacy Commission (privacy.gov.ph)</div>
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
