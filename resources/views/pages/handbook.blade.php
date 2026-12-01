@extends('layouts.app')

@section('title', 'Student Handbook — Christ Centered Academy of Lipa City Inc.')
@section('meta_description', 'Official Student Handbook of Christ Centered Academy of Lipa City Inc. containing organizational chart, history, mission, vision, core values, academic policies, grading system, and rules.')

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
            'name' => 'Student Handbook',
            'item' => route('handbook'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
/* =========================================================
   STUDENT HANDBOOK STYLING
========================================================= */
:root {
    --navy: #163b68;
    --navy-dark: #0f2b4d;
    --gold: #c93d3d;
    --ink: #20242a;
    --muted: #6c7480;
    --paper: #fff;
    --bg: #eef1f5;
    --line: #d9dee6;
    --soft: #f6f8fb;
}

.handbook-wrapper {
    background-color: var(--bg);
    padding: 30px 14px 70px;
    position: relative;
}

/* Toolbar & Sticky Navigation */
.handbook-toolbar {
    max-width: 816px;
    margin: 0 auto 24px;
    background: #ffffff;
    border-radius: 12px;
    padding: 14px 20px;
    box-shadow: 0 4px 20px rgba(15, 43, 77, 0.08);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border: 1px solid #dce3ec;
    position: sticky;
    top: 76px;
    z-index: 100;
    backdrop-filter: blur(10px);
}

.handbook-toolbar-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 15px;
    font-weight: 700;
    color: var(--navy-dark);
}

.handbook-toolbar-title i {
    width: 20px;
    height: 20px;
    color: var(--navy);
}

.handbook-toolbar-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.handbook-select {
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid var(--line);
    background: #ffffff;
    font-size: 13px;
    font-family: Arial, Helvetica, sans-serif;
    color: var(--ink);
    outline: none;
    cursor: pointer;
    max-width: 260px;
}

.handbook-select:focus {
    border-color: var(--navy);
}

.btn-handbook-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    background: var(--navy);
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    font-family: Arial, Helvetica, sans-serif;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}

.btn-handbook-action:hover {
    background: var(--navy-dark);
    color: #ffffff;
    transform: translateY(-1px);
}

.btn-handbook-outline {
    background: transparent;
    color: var(--navy);
    border: 1px solid var(--navy);
}

.btn-handbook-outline:hover {
    background: #eef4fb;
    color: var(--navy-dark);
}

/* Handbook Page Structure */
.handbook-book {
    margin: 0;
    padding: 0;
}

.handbook-page {
    position: relative;
    width: min(816px, calc(100vw - 28px));
    min-height: 1056px;
    margin: 0 auto 28px;
    padding: 48px 58px 62px;
    background: var(--paper);
    border: 1px solid #e2e6eb;
    border-radius: 4px;
    box-shadow: 0 14px 35px rgba(15, 43, 77, .12);
    overflow: hidden;
    scroll-margin-top: 140px;
    font-family: "Times New Roman", Times, serif;
}

.handbook-page::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, var(--navy), #356da8, var(--gold));
}

.handbook-page::after {
    content: "";
    position: absolute;
    left: 58px;
    right: 58px;
    bottom: 31px;
    height: 1px;
    background: var(--line);
}

.page-top {
    display: flex;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 26px;
    padding-bottom: 9px;
    border-bottom: 1px solid var(--line);
    color: #69717c;
    font: 700 8.5px/1.3 Arial, Helvetica, sans-serif;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.page-content {
    font-size: 13px;
    line-height: 1.5;
}

.page-content h1,
.page-content h2,
.page-content h3,
.page-content h4 {
    color: var(--navy-dark);
    font-family: "Times New Roman", Times, serif;
}

.page-content h2 {
    margin: 0 0 20px;
    text-align: center;
    font-size: 20px;
}

.page-content h3 {
    margin: 20px 0 10px;
    padding-bottom: 5px;
    border-bottom: 2px solid #e7ebf0;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: .02em;
    font-family: Arial, Helvetica, sans-serif;
    font-weight: 700;
}

.page-content h4 {
    margin: 14px 0 6px;
    font-size: 13px;
    font-family: Arial, Helvetica, sans-serif;
    font-weight: 700;
}

.page-content p {
    margin: 0 0 11px;
    text-align: justify;
}

.page-content ul,
.page-content ol {
    margin: 6px 0 13px 20px;
    padding-left: 18px;
}

.page-content li {
    margin-bottom: 5px;
    text-align: justify;
}

.page-content strong {
    font-weight: 700;
}

.quote {
    margin: 12px 0 16px;
    padding: 12px 16px;
    border-left: 4px solid var(--gold);
    background: #fbf8f0;
    color: #3c424a;
    font-style: italic;
}

.section-label {
    display: inline-block;
    margin: 4px 0 10px;
    padding: 5px 9px;
    border-radius: 999px;
    background: #eef4fb;
    color: var(--navy);
    font: 700 9px Arial, Helvetica, sans-serif;
    letter-spacing: .05em;
    text-transform: uppercase;
}

.info-card {
    margin: 10px 0 14px;
    padding: 12px 14px;
    background: var(--soft);
    border: 1px solid var(--line);
    border-radius: 10px;
}

.info-card p:last-child {
    margin-bottom: 0;
}

.two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.three-col {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}

.event-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 9px;
    margin: 12px 0 16px;
}

.event {
    padding: 9px 10px;
    border: 1px solid var(--line);
    border-radius: 9px;
    background: #fbfcfe;
}

.event b {
    display: block;
    margin-bottom: 3px;
    color: var(--navy);
}

.table-wrap {
    margin: 12px 0 16px;
    overflow-x: auto;
}

.handbook-page table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
}

.handbook-page th,
.handbook-page td {
    padding: 7px 8px;
    border: 1px solid #cfd5dd;
    vertical-align: top;
    text-align: left;
}

.handbook-page th {
    color: #fff;
    background: var(--navy);
    font-family: Arial, Helvetica, sans-serif;
    font-size: 10px;
}

.handbook-page tr:nth-child(even) td {
    background: #fafbfd;
}

.note {
    padding: 10px 12px;
    border-radius: 8px;
    background: #f5f7fa;
    color: #59616c;
    font-size: 11px;
}

.handbook-page .footer,
.handbook-page .page-footer {
    position: absolute;
    left: 58px;
    right: 58px;
    bottom: 14px;
    z-index: 2;
    display: flex;
    justify-content: space-between;
    color: #7b838e;
    font: 9px Arial, Helvetica, sans-serif;
    border-top: none;
    background: transparent;
    padding: 0;
}

/* =========================================================
   PAGE 1 REFERENCE PALETTE & ORGANIZATIONAL CHART
========================================================= */
#page-1 {
    --primary: #194ea1;
    --primary-dark: #123b7d;
    --accent: #9f3028;
    --text: #1f2937;
    --muted: #6b7280;
    --line: #b8c2d1;
    --border: #dce3ec;
    --card: #ffffff;
    --radius: 10px;
}

#page-1.handbook-page::before,
#page-1.handbook-page::after {
    display: none;
}

#page-1.handbook-page::before {
    display: block;
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, var(--navy), #356da8, var(--gold));
    border-radius: 4px 4px 0 0;
    z-index: 5;
}

#page-1 .page-content {
    width: 100%;
}

#page-1 .page-content h1 {
    margin: 0 0 8px;
    color: #172033;
    text-align: center;
    font-size: 25px;
    font-weight: 700;
}

#page-1 .page-subtitle {
    margin: 0 0 38px;
    color: var(--muted);
    text-align: center;
    font-size: 12px;
}

#page-1 .org-chart-wrapper {
    width: 100%;
}

#page-1 .org-chart {
    position: relative;
    width: 100%;
    padding: 5px 4px 20px;
    font-family: Arial, Helvetica, sans-serif;
}

#page-1 .connector-layer {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    overflow: visible;
    z-index: 1;
}

#page-1 .connector {
    fill: none;
    stroke: var(--line);
    stroke-width: 1.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    vector-effect: non-scaling-stroke;
}

#page-1 .chart-content {
    position: relative;
    z-index: 2;
}

#page-1 .top-level {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) minmax(240px, 1.25fr) minmax(180px, 1fr);
    gap: 28px;
    align-items: center;
    max-width: 900px;
    margin: 0 auto 34px;
}

#page-1 .board-members {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    max-width: 950px;
    margin: 0 auto 34px;
}

#page-1 .administration {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
    margin-bottom: 42px;
}

#page-1 .org-card {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    min-height: 66px;
    padding: 12px 14px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.045);
    text-align: center;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

#page-1 .org-card:hover {
    transform: translateY(-2px);
    border-color: #c5d2e2;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
}

#page-1 .org-card .name {
    color: #172033;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.3;
}

#page-1 .org-card .position {
    margin-top: 4px;
    color: var(--muted);
    font-size: 9px;
    font-weight: 500;
    line-height: 1.3;
}

#page-1 .person-card {
    min-height: 76px;
}

#page-1 .person-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: 10px 10px 0 0;
    background: #dbe7f8;
}

#page-1 .board-card {
    min-height: 70px;
    background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
    border-color: #cbd8e8;
}

#page-1 .board-card .name {
    color: var(--primary);
    font-size: 13px;
}

#page-1 .member-card {
    min-height: 72px;
}

#page-1 .admin-card {
    width: 220px;
    min-height: 62px;
    background: #f8fafc;
}

#page-1 .admin-card .name {
    color: var(--primary);
    font-size: 11px;
}

#page-1 .lower-section {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1.15fr 1fr 0.85fr;
    gap: 14px;
    padding-top: 28px;
}

#page-1 .org-column {
    min-width: 0;
}

#page-1 .column-title {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 30px;
    margin-bottom: 10px;
    color: #344054;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

#page-1 .lower-card {
    width: 100%;
    min-height: 50px;
    margin-bottom: 8px;
    padding: 10px;
    border-radius: 7px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
    font-size: 9px;
}

#page-1 .lower-card .name {
    font-size: 9.5px;
}

#page-1 .lower-card .position {
    font-size: 8px;
}

#page-1 .organization-list {
    padding: 11px 12px;
    background: #fafbfd;
    border: 1px solid var(--border);
    border-radius: 7px;
    color: #475467;
    font-size: 8px;
    line-height: 1.45;
    text-align: left;
}

#page-1 .organization-list strong {
    display: block;
    margin-bottom: 6px;
    color: #344054;
    font-size: 8px;
    text-align: center;
}

#page-1 .organization-list ul {
    margin: 0;
    padding-left: 15px;
}

#page-1 .organization-list li {
    margin-bottom: 2px;
}

#page-1 .page-footer {
    position: absolute;
    left: 56px;
    right: 56px;
    bottom: 24px;
    display: flex;
    justify-content: space-between;
    padding-top: 12px;
    border-top: 1px solid #edf0f4;
    color: #98a2b3;
    font-size: 9px;
}

/* =========================================================
   PAGE 4 / 5 — OFFICIAL CCA SEAL
========================================================= */
.page5-seal {
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 18px auto 22px;
}

.page5-seal img {
    width: 170px;
    height: 170px;
    object-fit: contain;
    display: block;
    filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.1));
}

/* =========================================================
   RESPONSIVE STYLING
========================================================= */
@media (max-width: 900px) {
    #page-1 .top-level {
        grid-template-columns: 1fr;
        max-width: 420px;
        gap: 14px;
    }

    #page-1 .board-members {
        grid-template-columns: repeat(2, 1fr);
        max-width: 650px;
    }

    #page-1 .lower-section {
        grid-template-columns: repeat(2, 1fr);
    }

    #page-1 .page-footer {
        left: 24px;
        right: 24px;
    }
}

@media (max-width: 700px) {
    .handbook-toolbar {
        top: 65px;
        padding: 10px 14px;
    }

    .handbook-page {
        width: 100%;
        min-height: 0;
        margin-bottom: 14px;
        padding: 43px 22px 58px;
        box-shadow: none;
    }

    .page-content {
        font-size: 14px;
    }

    .page-top {
        font-size: 7.5px;
    }

    .two-col,
    .three-col,
    .event-grid {
        grid-template-columns: 1fr;
    }

    #page-1 .org-chart-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
    }

    #page-1 .org-chart {
        min-width: 680px;
    }

    .handbook-page .footer,
    .handbook-page .page-footer {
        left: 22px;
        right: 22px;
    }

    .handbook-page::after {
        left: 22px;
        right: 22px;
    }
}

@media (max-width: 600px) {
    #page-1 .page-content h1 {
        font-size: 21px;
    }

    #page-1 .board-members {
        grid-template-columns: 1fr;
    }

    #page-1 .lower-section {
        grid-template-columns: 1fr;
    }

    #page-1 .admin-card {
        width: 100%;
        max-width: 260px;
    }

    #page-1 .page-footer {
        left: 16px;
        right: 16px;
        font-size: 8px;
    }
}

/* =========================================================
   PRINT STYLING
========================================================= */
@media print {
    body {
        background: #fff !important;
    }

    .handbook-toolbar,
    .navbar,
    .footer,
    #global-loader,
    .chatbot-bubble,
    .chatbot-window {
        display: none !important;
    }

    .handbook-wrapper {
        padding: 0 !important;
        background: #fff !important;
    }

    .handbook-page {
        width: 8.5in !important;
        min-height: 11in !important;
        margin: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        break-after: page !important;
        page-break-after: always !important;
    }

    .handbook-page:last-child {
        break-after: auto !important;
        page-break-after: auto !important;
    }
}
</style>

<div class="handbook-wrapper">
    <!-- STICKY TOOLBAR -->
    <div class="handbook-toolbar">
        <div class="handbook-toolbar-title">
            <i data-lucide="book-open"></i>
            <span>Student Handbook</span>
        </div>

        <div class="handbook-toolbar-actions">
            <select class="handbook-select" id="pageJumpSelect" aria-label="Jump to handbook page">
                <option value="#page-1">Page 1: Organizational Chart</option>
                <option value="#page-2">Page 2: CCA's History</option>
                <option value="#page-3">Page 3: Name, Verse & Slogan</option>
                <option value="#page-4">Page 4: The Seal, Vision & Mission</option>
                <option value="#page-5">Page 5: Core Values & Objectives</option>
                <option value="#page-6">Page 6: Curriculum & Kindergarten</option>
                <option value="#page-7">Page 7: Elementary & General Policies</option>
                <option value="#page-8">Page 8: Policies & Behavior</option>
                <option value="#page-9">Page 9: Behavioral Expectations & Discipline</option>
                <option value="#page-10">Page 10: Refunds, Fees & Assistance</option>
                <option value="#page-11">Page 11: Cancellations & Facilities</option>
                <option value="#page-12">Page 12: Facilities & Curfew</option>
                <option value="#page-13">Page 13: Activities & Organizations</option>
                <option value="#page-14">Page 14: Organizations & Grading</option>
                <option value="#page-15">Page 15: Grading Computation</option>
                <option value="#page-16">Page 16: Weights & Descriptors</option>
                <option value="#page-17">Page 17: Honors & Awards</option>
                <option value="#page-18">Page 18: Awards (Cont.) & Grade 6</option>
                <option value="#page-19">Page 19: Grade 6 Awards & Qualifications</option>
            </select>

            <button type="button" class="btn-handbook-action btn-handbook-outline" onclick="window.print()" title="Print or Save as PDF">
                <i data-lucide="printer" style="width:14px;height:14px;"></i>
                <span>Print / PDF</span>
            </button>

            <a href="{{ route('home') }}" class="btn-handbook-action" title="Back to Home">
                <i data-lucide="arrow-left" style="width:14px;height:14px;"></i>
                <span>Home</span>
            </a>
        </div>
    </div>

    <!-- MAIN BOOK CONTAINER -->
    <main class="handbook-book">

        <!-- =========================================================
             PAGE 1 — ORGANIZATIONAL CHART
        ========================================================= -->
        <section class="handbook-page" id="page-1">
            <div class="page-accent-top"></div>
            <div class="page-accent-bottom"></div>

            <!-- PAGE HEADER -->
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <!-- PAGE CONTENT -->
            <div class="page-content">
                <h1>Organizational Chart</h1>
                <p class="page-subtitle">Administrative and Organizational Structure</p>

                <!-- ORGANIZATIONAL CHART -->
                <div class="org-chart-wrapper">
                    <div class="org-chart" id="organizationChart">
                        <!-- SVG CONNECTOR LAYER -->
                        <svg class="connector-layer" id="connectorLayer" aria-hidden="true"></svg>

                        <!-- CHART CONTENT -->
                        <div class="chart-content">
                            <!-- TOP LEVEL -->
                            <div class="top-level">
                                <!-- CONSULTANT -->
                                <div class="org-card person-card" id="consultant">
                                    <div class="name">Filemon D. Alejandro</div>
                                    <div class="position">Consultant</div>
                                </div>

                                <!-- BOARD OF TRUSTEES -->
                                <div class="org-card board-card" id="board">
                                    <div class="name">Board of Trustees</div>
                                </div>

                                <!-- PRESIDENT / SCHOOL ADMINISTRATOR -->
                                <div class="org-card person-card" id="presidentAdmin">
                                    <div class="name">Philemon C. Alejandro Jr.</div>
                                    <div class="position">
                                        President /<br>
                                        School Administrator
                                    </div>
                                </div>
                            </div>

                            <!-- BOARD MEMBERS -->
                            <div class="board-members">
                                <div class="org-card member-card" id="vpSchoolHead">
                                    <div class="name">Ma. Venus P. Alejandro</div>
                                    <div class="position">Vice President /<br>School Head</div>
                                </div>

                                <div class="org-card member-card" id="secretary">
                                    <div class="name">Lovely Grace U. Katigbak</div>
                                    <div class="position">Secretary</div>
                                </div>

                                <div class="org-card member-card" id="auditor">
                                    <div class="name">Alexander Katigbak</div>
                                    <div class="position">Auditor/School Chaplain</div>
                                </div>

                                <div class="org-card member-card" id="treasurer">
                                    <div class="name">Jovi An U. Garcia</div>
                                    <div class="position">Treasurer</div>
                                </div>
                            </div>

                            <!-- ADMINISTRATION -->
                            <div class="administration">
                                <div class="org-card admin-card" id="administrator">
                                    <div class="name">School Administrator</div>
                                </div>

                                <div class="org-card admin-card" id="schoolHead">
                                    <div class="name">School Head</div>
                                </div>
                            </div>

                            <!-- LOWER ORGANIZATION -->
                            <div class="lower-section" id="lowerSection">
                                <!-- ADVISERS -->
                                <div class="org-column" id="colAdvisers">
                                    <div class="org-card lower-card"><div class="name">Kindergarten Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 1 Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 2 Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 3 Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 4 Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 5 Adviser</div></div>
                                    <div class="org-card lower-card"><div class="name">Grade 6 Adviser</div></div>
                                </div>

                                <!-- SCHOOL ORGANIZATIONS -->
                                <div class="org-column" id="colOrganizations">
                                    <div class="org-card lower-card">
                                        <div class="name">Parents and Teachers' Fellowship</div>
                                    </div>
                                    <div class="org-card lower-card">
                                        <div class="name">Chairperson, Child Protection Committee</div>
                                    </div>
                                    <div class="org-card lower-card">
                                        <div class="name">Adviser, Council of Students</div>
                                    </div>
                                    <div class="org-card lower-card">
                                        <div class="name">Adviser, School Paper</div>
                                    </div>
                                    <div class="organization-list">
                                        <strong>Advisers of other organizations;</strong>
                                        <ul>
                                            <li>Boy and Girl Scouts</li>
                                            <li>Arts Club</li>
                                            <li>Dance Club</li>
                                            <li>Music Club</li>
                                            <li>Speech and Teatro Club</li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- SCHOOL SERVICES -->
                                <div class="org-column" id="colServices">
                                    <div class="org-card lower-card"><div class="name">Assistant School Head</div></div>
                                    <div class="org-card lower-card"><div class="name">School Chaplain</div></div>
                                    <div class="org-card lower-card"><div class="name">Registrar / Secretary</div></div>
                                    <div class="org-card lower-card"><div class="name">Accountant</div></div>
                                    <div class="org-card lower-card"><div class="name">Librarian</div></div>
                                    <div class="org-card lower-card"><div class="name">Counselling Personnel</div></div>
                                    <div class="org-card lower-card"><div class="name">Health, Cleanliness and Orderliness Coordinator</div></div>
                                </div>

                                <!-- OPERATIONS -->
                                <div class="org-column" id="colOperations">
                                    <div class="org-card lower-card"><div class="name">Maintenance Personnel and Security</div></div>
                                    <div class="org-card lower-card"><div class="name">Property Custodian</div></div>
                                    <div class="org-card lower-card"><div class="name">Food Services Personnel</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PAGE 1 FOOTER -->
            <footer class="page-footer">
                <span>Page 1</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 2 — HISTORY
        ========================================================= -->
        <section class="handbook-page" id="page-2">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>CCA's History — How It All Began...</h2>

                <div class="quote">
                    “All things were made by Him; and without Him was not anything made that was made.”
                    <br><strong>John 1:3</strong>
                    <br><br>
                    In His own time, God makes all things beautiful...
                </div>

                <p>
                    Way back in 2003, seeing a need for a Christ-centered education for pre-schoolers, a tutorial
                    center was started by Rev. Nelson Cerezo and his wife, Beth. The center, which used the church's
                    facility and premises, was known then as Evangel Tutorial Center, and it offered pre-school
                    education for free and became a ministry for Evangel Baptist Church of Lipa (EBCL).
                </p>

                <p>
                    After a year, Mrs. Beth Cerezo was joined by another teacher, Mrs. Ma. Venus P. Alejandro,
                    who worked part time as a volunteer preparatory teacher. When the Cerezos left to heed God's
                    calling for them to a new ministry, Tr. Venus became God's channel of blessing to nearly 250
                    pupils who finished their pre-school education from 2005–2012. Through these years, Tr. Venus
                    was ably supported by the leadership of EBCL under Pastor Alexander F. Katigbak and later,
                    Pastor Norman N. Nacita. She was especially helped by other church volunteers.
                </p>

                <p>
                    In 2012, EBCL, through the leadership of Pastor Norman Nacita, initiated the application of a
                    school permit from the Department of Education (DepEd) to meet the demands of the government
                    decreed K to 12 Curriculum. The processing of the documents was initially carried out by Pastor
                    Elie Casipe. It was during School Year 2012–2013 that Evangel Tutorial Center was phased out
                    and a new school existed as Christ Centered Academy of Lipa City Inc. (CCALCI), as approved by
                    the Securities and Exchange Commission.
                </p>

                <p>
                    While the papers for the application of the DepEd permit of CCALCI were being processed,
                    Tr. Michelle Nacita handled the first batch of eight CCALCI pupils taking the Kindergarten 1
                    or Junior Kindergarten program.
                </p>

                <p>
                    Through the unseen workings of God's hands, Pastor Casipe left an unfinished job as he ventured
                    out of EBCL to work in another place in the middle of 2012. Pastor Norman Nacita then passed on
                    the responsibility to Mr. Philemon and Tr. Venus Alejandro to carry out the task of continuing
                    the processing of documents necessary for the acquisition of a permit to operate from the
                    Department of Education.
                </p>

                <div class="quote">For with God nothing is impossible...</div>

                <p>
                    Finally, in May 2013, Christ Centered Academy was given a permit by the Department of Education
                    to operate under the K to 12 curriculum offering Kindergarten (K1) and Preparatory (K2). On its
                    second year as Christ Centered Academy of Lipa City, Inc., with Tr. Ma. Venus P. Alejandro as Teacher
                    and School Head, there were seven K2 pupils and six K1 pupils.
                </p>

                <p>
                    During School Year 2013–2014, through God's leading, Tr. Venus, with technical help from
                    Ms. Jovi An U. Garcia, proceeded to process the application for permit to operate Level/Grade
                    One for the next academic year. By God's grace, everything went smoothly and in December 2013,
                    the DepEd granted CCALCI the permit to operate Grade 1 for the next school year.
                </p>

                <p>
                    It was also during this school year that EBCL, through Pastor Nacita and the church officers,
                    bestowed to Mr. Philemon and Mrs. Venus Alejandro full authority to operate CCALCI.
                </p>

                <p>
                    During School Year 2014–2015, God gave CCALCI the opportunity to nurture eight Kindergarten 1
                    pupils with Tr. Czshevinah Hae P. Alejandro as their teacher. There were also seven Kindergarten 2
                    pupils and six Grade One pupils under Teacher Ma. Venus P. Alejandro. The number of pupils and
                    teachers has grown steadily thereafter.
                </p>

                <p>
                    On June 30, 2017, the Department of Education granted CCALCI Recognition to its Kindergarten
                    Course and permit to operate Grades 1–6. By SY 2017–2018, CCALCI had a population of 80 pupils,
                    and last SY 2018–2019 there were 116 pupils. In SY 2019–2020, it was a banner year because
                    CCA's first batch of Grade 6 pupils graduated in its first ever Commencement Exercises.
                </p>
            </div>

            <footer class="footer">
                <span>Page 2</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 3 — HISTORY CONTINUATION / NAME / VERSE / SLOGAN
        ========================================================= -->
        <section class="handbook-page" id="page-3">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <div class="quote">“God's work done in God's ways will never lack God's supply.” — Hudson Taylor, Missionary to China</div>

                <p>
                    From the planning stage to the processing of the necessary papers, to the laying on March 12,
                    2014 of the foundations of the building and the construction of the first six rooms which were
                    to serve as home for Christ Centered Academy up to the last job on the site was done, God's
                    provisions had never been found lacking.
                </p>

                <p>
                    Armed only with prayers and a child-like faith in a great and mighty God, Mr. Philemon and
                    Tr. Venus Alejandro, as God's stewards, walked through the adventure of trusting in God's
                    dealing through them and through people whom He caused to be His army of financial providers,
                    helpers, planners, laborers, and prayer warriors, for the completion of the one-storey building
                    built on an approximately 500 square meter lot in Purok 1, Inoslubon, Lipa City, provided by
                    God for such purpose just in time for the opening of SY 2014–2015.
                </p>

                <p>
                    One person worthy of mentioning whom God has caused to be a channel of His financial provisions
                    is no other than Mr. Filemon D. Alejandro or Daddy Alejandro to everyone, whose generosity,
                    love, and encouragement have been reflections of God's goodness. By SY 2018–2019, additional
                    nine rooms had been constructed in the now second-storey building of the institution.
                </p>

                <div class="quote">
                    “In this world you will have trouble. But take heart! I have overcome the world.” John 16:33
                </div>

                <p>
                    But just like any other institution, CCA is not exempted from experiencing trials. It was in
                    year 2020 that CCALCI had been greatly affected by first, the Taal Volcanic eruption and then
                    one month later, with the COVID-19 pandemic. When the pandemic struck, there was a drastic
                    effect in the number of pupils enrolled.
                </p>

                <p>
                    In the first year of the pandemic, ONLINE LEARNING became the mode of learning with only 46
                    pupils from the pre-pandemic number of 151 pupils. Then on the second year, the number of pupils
                    increased slightly to 53 pupils. There were many private educational institutions that stopped
                    operation during the season of the pandemic, but by the grace of God, despite the financial
                    challenges, CCA continued to operate and stayed on its track.
                </p>

                <p>
                    By SY 2022–2023, God blessed CCA with 88 pupils and the construction of the annex building
                    which caters to the school canteen was almost completed and started operation. Another blessing
                    from God is that CCA received the recommendation for approval for the Recognition of its
                    Elementary Course for Grades 1–6 from the Department of Education.
                </p>

                <p>
                    God has been really good! His goodness never changes. He is the same yesterday, today, and
                    tomorrow. The story of Christ Centered Academy of Lipa City Inc. is God's story, History.
                    Improvements done in CCALCI in the years to come will continue to be a living testament of
                    God's faithfulness.
                </p>

                <p>
                    CCA will continue to attempt great things for God, and expect great things from Him.
                    The best is yet to come! For all these, to God be the glory and honor!
                </p>

                <h3>The Name</h3>
                <p>
                    Christ Centered Academy of Lipa City Inc. or CCALCI is the SEC registered name of the institution.
                    As the name implies, Christ is acknowledged as the center of everything that was, that is, and
                    that will be. It is the ultimate goal of CCALCI to bring honor and glory first and foremost to
                    Jesus Christ, our Lord and our Savior, for whom the academy has been named. Pupils of CCALCI
                    may simply be called CCAians and, in informal settings, the school may simply be addressed as
                    Christ Centered Academy or CCA.
                </p>

                <h3>The Institutional Verse</h3>
                <div class="quote">“And Jesus grew in wisdom and stature, and in favor with God and men.” — Luke 2:52</div>

                <p>
                    This verse is the heart of CCALCI's vision for well-rounded individuals who, like Jesus Christ,
                    will grow up with Godly wisdom both in academics and in making decisions, are physically healthy,
                    have a wonderful relationship with their Creator, and are emotionally balanced and with the
                    character to sustain healthy relationships with their family, school, and community members.
                </p>

                <h3>The Institutional Slogan</h3>
                <p><strong>“We love what we do, and we do what we love.”</strong></p>
                <p>
                    This slogan manifests our battle cry for excellence: giving our best in what we do because we
                    enjoy what we are doing.
                </p>
            </div>
            <footer class="footer">
                <span>Page 3</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 4 — SEAL / VISION / MISSION
        ========================================================= -->
        <section class="handbook-page" id="page-4">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <div class="page5-seal">
                    <img src="{{ asset('images/logo1.png') }}" alt="Official Seal of Christ Centered Academy of Lipa City Inc.">
                </div>
                <h2>The Seal</h2>

                <div class="info-card">
                    <strong>This is the official seal of Christ Centered Academy of Lipa City Inc.</strong>
                </div>

                <h3>Meaning of Symbols</h3>

                <h4>The Cross</h4>
                <p>
                    The cross symbolizes the person of Jesus Christ for whom the academy has been named.
                    It is a loving and constant reminder that the institution's very reason for existence is to
                    bring glory and honor to Him.
                </p>

                <h4>The Flames</h4>
                <p>
                    Where there is fire, there is warmth, energy, and an upward sense of direction.
                    The tri-color flames symbolize the following:
                </p>

                <ol type="A">
                    <li>
                        <strong>The red flame</strong> represents CCALCI's desire to create a loving environment where
                        each individual will develop his/her full potential as a person. The red color is the symbol
                        of God's love for us when He sent His only begotten Son, Jesus Christ, who willingly gave His
                        life for us that we may have eternal life.
                    </li>
                    <li>
                        <strong>The yellow flame</strong> indicates the energy or the God-given potential that every
                        individual in CCALCI has, from the administration, faculty, staff and the student body up to
                        the parents and the other stakeholders in our community.
                    </li>
                    <li>
                        <strong>The orange flame</strong> symbolizes the upward direction that CCALCI aims to go:
                        to produce pupils or graduates who are the best in academics, in character, and in service.
                        All these are for God's glory.
                    </li>
                </ol>

                <h4>The Bible</h4>
                <p>
                    Proverbs 1:7 emphasizes, <em>“The FEAR of the LORD is the beginning of KNOWLEDGE.”</em>
                    CCALCI humbly acknowledges that God is the Supreme Source of knowledge and that the Bible is
                    God's blueprint for every person to follow so he/she may receive God's promise in Joshua 1:9:
                    <em>“…For then, you will make your way prosperous, and then you will have good success.”</em>
                </p>

                <h3>Vision</h3>
                <p>
                    We, at Christ Centered Academy of Lipa City Inc., aspire to transform the lives of our children,
                    who, like Christ, will have the wisdom to deal with situations and higher learnings; be physically
                    fit to do their work at home, in school, and in the community; be socially adjusted with others;
                    and are God-fearing.
                </p>

                <h3>Mission</h3>
                <p>
                    To create a loving environment where each individual will develop his/her full potential as a
                    person and thus, be inspired to do all things for God's glory.
                </p>
            </div>
            <footer class="footer">
                <span>Page 4</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 5 — CORE VALUES / GOAL / OBJECTIVES
        ========================================================= -->
        <section class="handbook-page" id="page-5">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Our Core Values</h2>
                <p>As members of the CCALCI family, our ideals are:</p>

                <div class="two-col">
                    <div class="info-card"><strong>Excellence</strong><p>Let us always do our best for God's glory, be it in character, academics, in extra-curricular activities, or even in keeping ourselves and our surroundings clean.</p></div>
                    <div class="info-card"><strong>Love</strong><p>Love is the greatest gift that we can offer to each other so we can accept one another just the way God has made each of us. It is best shown through sharing ourselves to others through our time, talents, and resources.</p></div>
                    <div class="info-card"><strong>Respect</strong><p>Respect is an offshoot of love. We show respect by not talking behind another person, turning off our cellphones when someone speaks, not letting other people wait for us, and listening to another person's opinion.</p></div>
                    <div class="info-card"><strong>Integrity</strong><p>We finish what we have started. We fulfill promises we have made. We stay focused on our goal and don't change course halfway. We commit to do what is right in God's eyes.</p></div>
                    <div class="info-card"><strong>Teamwork</strong><p>Let us do things together right. TEAM stands for: Together Everyone Achieves More. Educating kids is not for teachers only; it is also a parent's responsibility.</p></div>
                    <div class="info-card"><strong>Faith</strong><p>When we believe in our hearts that by God's grace we can do something, no matter how difficult or impossible, we will be able to accomplish things together for His glory.</p></div>
                    <div class="info-card"><strong>Joyfulness</strong><p>A smile goes a long way to brighten a person's day. At CCALCI let us radiate a spirit of joy in everything we do by giving our best smiles to one another.</p></div>
                    <div class="info-card"><strong>Patriotism</strong><p>The Philippines is God's gift to us. Let us zealously show our love for our country by working in solidarity with our government and safeguarding our freedom at all times.</p></div>
                </div>

                <h3>Our Goal</h3>
                <p>
                    We aim to be one of the leading educational institutions here in Lipa City that offers quality
                    yet affordable Christ-centered education specifically from Kindergarten to Grade Six.
                </p>

                <h3>Our Objectives</h3>
                <ol>
                    <li>To encourage CCALCI pupils to grow in <strong>WISDOM</strong> like Jesus Christ by instilling in them the truth that the fear of the Lord is the beginning of wisdom, and wisdom can be gained first and foremost through reading the Bible.</li>
                    <li>To provide activities and experiences for them to grow in <strong>STATURE</strong>: healthy, strong, and physically fit to help do household chores at home and appreciate even at their young age the values of family and work.</li>
                </ol>
            </div>
            <footer class="footer">
                <span>Page 5</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 6 — OBJECTIVES / CURRICULUM / KINDERGARTEN
        ========================================================= -->
        <section class="handbook-page" id="page-6">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Our Objectives & Curriculum</h2>

                <ol start="3">
                    <li>To guide the pupils in appreciating the power of God in all His creations and help them connect the truth that in every experience and every lesson learned, there is a magnificent God to thank for. In doing so, they will grow to be <strong>IN FAVOR WITH GOD</strong>.</li>
                    <li>To train them into thinking analytically on what actions to do and what words to say best in front of people so they will <strong>GAIN FAVOR</strong> among their elders, friends, neighbors, and other members of society. Thus, they are more prepared to deal with people and situations and become better individuals and citizens.</li>
                </ol>

                <h3>Our Curriculum</h3>
                <p>
                    CCALCI adopts the Department of Education required K–12 Basic Education Curriculum. In addition,
                    CCALCI strives to integrate Bible-laden values in all learning areas as modelled by the teachers,
                    the living curriculum in the classroom, who must model consistent Christian lives.
                </p>
                <p>
                    Furthermore, we include in our curriculum a Reading and Oral Communication Skills program which,
                    in today's mounting technological advancements, has become a lost art especially for the younger
                    generation.
                </p>

                <h3>Specific Objectives of the Kindergarten Level</h3>
                <p>At the end of the Kindergarten program, the pupils are expected to:</p>
                <ol>
                    <li>Acquire a knowledge of God's creations and an understanding of a God who is the Supreme Creator of all living and non-living things and whose love for all His creations is beyond compare and therefore He is worthy to be given praises, honor, and glory at all times.</li>
                    <li>Express themselves clearly and properly through actions and oral communication their feelings, thoughts, ideas, and physical conditions.</li>
                    <li>Engage themselves in a group conversation by being able to listen well and at the same time join in the conversation joyfully.</li>
                    <li>Achieve a sense of appreciation and responsibility for their own sexuality or gender while at the same time respecting the opposite sex/gender.</li>
                    <li>Develop basic skills of being able to do tasks on their own like washing hands, going to the toilet, eating, dressing-up, walking and sitting properly, organizing their things, and keeping themselves clean most of the time.</li>
                    <li>Show pride in being Filipinos and show love for their country, the Philippines.</li>
                    <li>Develop reading and writing skills of simple everyday words both in English and Filipino.</li>
                    <li>Develop a mastery of the different skills in mathematics like classification of colors, shapes, sizes, counting and writing numbers, telling time, and doing simple operations in addition and subtraction.</li>
                    <li>Develop a healthy mind and body through eating the proper kinds of food as served in the school's feeding program and joining in the different physical activities.</li>
                    <li>Develop physical skills like walking, running, jumping, dancing, and playing simple games.</li>
                </ol>
            </div>
            <footer class="footer">
                <span>Page 6</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 7 — ELEMENTARY OBJECTIVES / GENERAL POLICIES
        ========================================================= -->
        <section class="handbook-page" id="page-7">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Elementary Objectives & General Policies</h2>

                <h3>Specific Objectives of the Grade School / Elementary Level</h3>
                <p>
                    At the end of the six-year integrated curricular and co-curricular programs, the Grade School
                    pupils are expected to have acquired the basic skills required of them for Grades 1–6.
                    They should be able to:
                </p>
                <ol>
                    <li>Acknowledge the presence of God, the Supreme Creator, in their lives and enjoy the knowledge that He made them just the way they are and no matter what happens, they can put their trust in Him.</li>
                    <li>Make everyday choices wisely based on what God says in His Word, the Bible.</li>
                    <li>Comprehend and interpret reading materials suited to their grade level.</li>
                    <li>Express freely, correctly, and effectively their thoughts, feelings, ideas, experiences, and physical conditions both in written and oral forms using English and Filipino as media on topics suited to their age or level.</li>
                    <li>Apply scientific processes such as observation, comparison, contrast, classification, analysis, inference, measurement, experimentation, and verification in providing solutions to everyday problems and/or coming up with a novel idea or invention.</li>
                    <li>Perform with standard speed and accuracy the four basic operations in Mathematics and apply mathematical concepts and principles in solving problems related to everyday lives.</li>
                    <li>Express themselves creatively in Music and Art and use these God-given talents for the benefit of others and for God's glory.</li>
                    <li>Achieve a sense of appreciation and responsibility for their own sexuality or gender and body parts while respecting and appreciating physical distinctions of the opposite sex/gender.</li>
                    <li>Address their nutritional and physical needs by engaging themselves in proper eating, physical fitness, and good work habits.</li>
                    <li>Manifest their pride as Filipinos by their ability to tell about their distinct cultural heritage, historical sites and personages, perform Filipino folk songs and dances, and show respect for acceptable Filipino customs and traditions.</li>
                    <li>Engage in worthy technology-related programs in computer and robotics to better their and others' lives.</li>
                </ol>

                <h3>General Policies</h3>
                <ol>
                    <li>Your enrolment as a pupil in CCALCI is taken as expressed willingness on your part and your parents/guardians to:
                        <ol type="a">
                            <li>abide by and commit to the rules and regulations of the school;</li>
                            <li>join in all school-sponsored or related activities; and</li>
                            <li>respect and adhere to the core values expected of a member of the CCALCI family.</li>
                        </ol>
                    </li>
                    <li>It is your duty and responsibility, parents, to check on your child's Assignment Notebooks and GCs on Messenger so you can keep on track of correspondence from the school.</li>
                    <li>Should you have any problem, comment, question, or suggestion regarding your child's progress, please feel free to write a private message, letter, or confer with your child's teacher or the administration, provided that you secure an appointment a day before at the Business Office.</li>
                    <li>Parents and guardians are expected to wear proper attire when transacting business within the school premises. Please refrain from wearing short shorts and sandos.</li>
                    <li>Parents, guardians, or visitors are not allowed to go directly to the classrooms. Messages, materials, lunch boxes, etc. for students must be channeled through the guard or Business Office.</li>
                    <li>Should an emergency arise and the pupil needs to be called out of class and/or leave the school premises, a Permit Slip will be issued and signed only by the School Head or Assistant School Head.</li>
                    <li>You are requested to bring your child to school not earlier than 15 minutes before class times and to fetch him/her not later than 30 minutes after class hours.</li>
                    <li>There is a designated waiting area for parents/guardians. No parents/guardians are allowed to stay inside the school premises unless there is an activity or function where your presence is needed.</li>
                    <li>Attendance and punctuality are strictly monitored and shall reflect in the pupil's Form 9 or Report Card.</li>
                    <li>Only pupils whose absences and tardiness are excused will be given make-up seatworks, quizzes, long tests, or missed performances.</li>
                    <li>An absence or tardiness is considered excused if the adviser or School Head has been properly informed beforehand through a message and upon return to class after a long absence (2 days or more), the pupil shall present a letter of excuse from his/her parent/guardian.</li>
                    <li>Valid reasons for absences or tardiness include illness, medical treatment, or any unforeseen tragic incident within the family (e.g. death, accident, or calamity like fire).</li>
                </ol>
            </div>
            <footer class="footer">
                <span>Page 7</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 8 — GENERAL POLICIES / BEHAVIOR
        ========================================================= -->
        <section class="handbook-page" id="page-8">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>General Policies & Behavioral Expectations</h2>

                <h3>General Policies — Continued</h3>
                <ol start="13">
                    <li>All school-sponsored activities are part of your child's extra-curricular performance and shall be given designated points in each learning area that corresponds to the specific activity. Extra points in the quarter grade are also given for winners in different monthly competitions.</li>
                    <li>In application of health lessons in Science and Health, the school offers healthy snacks for Php 30.00 each day. Lunch for pupils costs Php 50.00. Starting on the second month of the school year, each pupil is required to have the veggie meal during Health Break to develop a healthy habit of eating vegetables.</li>
                    <li>Pupils are not allowed unless required to bring their cell phones, tablets, iPads or any gadget within the school premises. Should a child want to call or send a message, he/she can use the phones at the Business Office.</li>
                    <li>Any item found within the school premises should be returned promptly to the Business Office or class adviser and displayed at the Lost and Found corner box.</li>
                    <li>No selling of any kind is allowed in the school premises except in the school canteen by canteen personnel. Teachers are not allowed to sell anything to pupils and their parents/guardians and vice versa during school days.</li>
                    <li>While giving gifts to teachers or staff is one way to show appreciation, gifts are recommended only during Teachers' Day, Birthday, Christmas, Hearts' Day, and/or Final Thanksgiving Day to avoid thoughts of favoritism.</li>
                    <li>Should you choose to celebrate your child's birthday in school, please inform the class adviser a week before the said date and coordinate with the adviser.</li>
                    <li>The school guard/class adviser has the right not to allow the child to be fetched by someone unknown to him/her.</li>
                    <li>Should there be a change with regards to your child's fetcher, please send a letter or message informing the school.</li>
                    <li>School properties like chairs, tables, doors, laboratory materials, books, etc. are to be replaced or the corresponding amount of the said property paid if it has been found to be vandalized by the pupil.</li>
                </ol>

                <h3>General Behavioral Expectations</h3>
                <div class="quote">
                    Proverbs 29:17: “Discipline your son, and he will give you rest; Yes, he will give delight to your heart.”
                </div>

                <p>
                    At CCALCI, we aim to promote genuine Character Development and provide a good classroom and
                    campus atmosphere. We can do this through love tempered with discipline. Discipline is a form
                    of guidance. We believe that one of the main objectives of education is the development of
                    personal discipline for self-direction, preparing pupils to be good family members and citizens
                    through obedience to God, adherence to the set of rules and regulations, submission to authority,
                    and respect to self and others.
                </p>

                <p>
                    The expected manifestations of good behavior show that our pupils have internalized the ideals
                    or core values of the school and that outside of the four walls of CCALCI, each child is to be a
                    wholesome reflection of what CCALCI is.
                </p>

                <ol>
                    <li>Accept and celebrate the differences of each person in the campus/classroom. Do not laugh at or bully another just because he/she is different from you. Differences may include physical appearance, religious belief, race, language, mental ability, etc.</li>
                    <li>Use words that do not hurt or downgrade the self-worth of another. Absolutely no cursing and insulting. Avoid name-calling, laughing at others' mistakes, and pointing out physical defects.</li>
                    <li>Take good care of school properties like classroom walls, chairs, tables, books, and toys. These are for future use. Do not write or color on them or throw them around.</li>
                </ol>
            </div>
            <footer class="footer">
                <span>Page 8</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 9 — BEHAVIOR / DISCIPLINARY MEASURES
        ========================================================= -->
        <section class="handbook-page" id="page-9">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Behavioral Expectations</h2>

                <ol start="4">
                    <li>Avoid any form of behavior such as throwing, shouting, running, or boisterous laughter that disturbs classes or campus activities, classmates and friends.</li>
                    <li>Greet joyfully your teachers, staff, members of the administration, visitors, and even your fellow CCAians whenever you see them.</li>
                    <li>Help maintain cleanliness and order in the classroom, corridors, restrooms, canteen, and school surroundings by:
                        <ul>
                            <li>throwing trash in the proper trash can;</li>
                            <li>using the toilet bowl properly after each use;</li>
                            <li>turning off the faucet after using it;</li>
                            <li>putting things such as chairs, tables, books, toys, etc. in order after using them; and</li>
                            <li>turning off electric fans and/or lights when not in use.</li>
                        </ul>
                    </li>
                    <li>Walk slowly and carry your shoes or sandals as you walk. Running is strictly prohibited.</li>
                    <li>Stay only in your classroom during class hours and do not enter other areas of the school.</li>
                    <li>Stay inside the school premises until dismissal time. You will not be allowed to leave once you have entered the school campus unless a duly signed pass from the School Head is presented to the school guard.</li>
                    <li>Report to your teacher any bullying and fighting that you have seen, experienced, or heard about.</li>
                    <li>Avoid bringing to school pointed or sharp materials like knives or sword-like objects made of metal or plastic that can physically harm other children.</li>
                    <li>Wear the school uniform with black shoes and white socks. ID's once available should be worn at all times.</li>
                    <li>Please take note of what to wear on special days:
                        <ul>
                            <li>Monday to Wednesday (starting October) — School Uniform</li>
                            <li>Tuesday and Thursday (starting October) — Scouting Uniform</li>
                            <li>First and 4th Thursday (starting October) — Expression Day, where a pupil may wear appropriate non-uniform attire</li>
                        </ul>
                        Pupils who already have School and PE Uniforms may wear those uniforms during September.
                    </li>
                    <li>Go to your classes regularly and, as much as possible, come to each class on time and well-prepared.</li>
                    <li>Use polite expressions like “May I go out?”, “Excuse me,” “Thank you,” and “Please.”</li>
                    <li>Gum is prohibited within the school premises.</li>
                    <li>Return to your teacher anything that you may find so it can be returned to its owner.</li>
                    <li>Ask permission from your teacher for any book, material, or school property you may want to borrow or bring home. A borrower's card will be issued to you.</li>
                    <li>Tell the truth when you are asked why you are absent or late.</li>
                    <li>Do your school works on your own and don't copy from your classmates.</li>
                    <li>Keep yourself neat and well-kept. This includes a proper haircut for boys and properly combed hair for girls. Keep fingernails short and clean.</li>
                </ol>

                <h3>CCALCI's Disciplinary Measures</h3>
                <p>
                    Pupils are expected to observe and obey the school's rules and regulations. Should any violation
                    be committed, the following actions will be taken:
                </p>
                <ol>
                    <li>First offense — conference with the Adviser.</li>
                    <li>Second offense — conference with the Adviser and Counseling Personnel.</li>
                    <li>Third offense — conference with the Adviser, Counseling Personnel and School Head, with written notice sent to the parent and/or guardian.</li>
                    <li>Fourth successive offense — conference with the Counseling Personnel, School Head, and Parent/Guardian.</li>
                </ol>

                <div class="note">
                    Should any serious violation be committed that can affect the rights of another child, the school
                    may apply appropriate child-protection procedures and corresponding sanctions.
                </div>
            </div>
            <footer class="footer">
                <span>Page 9</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 10 — FEES
        ========================================================= -->
        <section class="handbook-page" id="page-10">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>On Refunds and Payment of Tuition and Other School Fees</h2>

                <h3>A. Refund Policy</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Schedule of Refund</th>
                                <th>Penalty Charge</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Before the start of classes</td>
                                <td>Reservation Fee of Php 4,000.00</td>
                            </tr>
                            <tr>
                                <td>Within 7 calendar days from start of classes</td>
                                <td>10% of Total Tuition Fee due for the school year + Php 6,000.00 for Other School Fees</td>
                            </tr>
                            <tr>
                                <td>Beyond 7 calendar days but not beyond 14 calendar days from the start of classes</td>
                                <td>20% of Total Tuition Fee due for the school year + Php 6,000.00 for Other School Fees</td>
                            </tr>
                            <tr>
                                <td>Beyond 14 days from the start of classes but not beyond 30 days from the start of classes</td>
                                <td>50% of Total Tuition Fee due for the school year + Php 6,000.00 for Other School Fees</td>
                            </tr>
                            <tr>
                                <td>Beyond 30 days onwards of classes</td>
                                <td>100% of Total Assessment</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h3>B. Modes of Payment</h3>
                <ul>
                    <li><strong>Full Payment</strong> — The Down Payment of Php 5,000.00 of the Other School Fees (OSF) can be made, which is non-refundable but is deductible from the total assessed fee. The full payment can be paid on or before the date indicated in the Schedule of Fees to avail of any discount offered by the school.</li>
                    <li><strong>Installment</strong> — The Down Payment of Php 5,000.00 can be made, which is non-refundable but is deductible from the total assessed fee. The other school fees (OSF) should be paid on or before the date indicated in the Schedule of Fees provided by the Business Office. Monthly fee is due every 15th day of the month starting August 15 up to May 15. Late payment may incur a penalty.</li>
                </ul>

                <h3>On Transferring to Another School</h3>
                <p>
                    If a pupil transfers to another school during or after the school year, the Report Card or Form 9
                    and Form 10 (previously Form 137) and other documents shall only be released after payment of
                    the total assessment fee and other dues for the whole school year.
                </p>

                <h3>On New Enrollees and Transferees from Other School</h3>
                <ul>
                    <li>New Kindergarten enrollees are required to submit their original birth certificate from the PSA, NSO, or the Civil Registrar.</li>
                    <li>For transferees, they are to submit their original birth certificate, report card or Form 9, and Form 10 (previously Form 137).</li>
                </ul>

                <h3>On Financial Assistance</h3>
                <h4>A. Early Enrollees</h4>
                <p><strong>FULL PAYMENTS</strong> of Tuition Fee (TF) and Other School Fee (OSF) on the designated dates in the Schedule of Fees as released by the Business Office will receive the following discounts:</p>
                <ul>
                    <li>By June 30 — Less Php 1,000.00 for full payment of OSF and TF</li>
                    <li>By June 30 — Less Php 500.00 for full payment of OSF</li>
                    <li>By July 30 — Less Php 500.00 for full payment of OSF and TF</li>
                </ul>

                <h4>B. For Siblings</h4>
                <p>2nd child enrolled — 20% discount on TF; 3rd child enrolled — 30% discount on TF.</p>

                <h4>C. For Referrals</h4>
                <p>Every enrolled referral — Less Php 200.00 from Other School Fees. Please inform the Business Office for any enrolled referral that you have made.</p>

                <h4>D. For Children of Regular Employees of CCALCI</h4>
                <p>A maximum of only two children enrolled will be given discounts as agreed upon by the School Board.</p>

                <h4>E. For Highly Competitive Athletes</h4>
                <p>Discounts will be given as agreed upon by the School Board after evaluation of the athlete's credentials.</p>

                <div class="note"><strong>Note:</strong> Only one financial assistance is applicable to the child enrolled for the school year, whichever is higher.</div>

                <h3>On Identification Cards</h3>
                <ul>
                    <li>Lost ID's of students should be replaced immediately with a replacement fee of Php 200.00.</li>
                    <li>Fetchers will be given an ID at the start of the school year to be presented to the Security Guard to ensure the safety of our pupils.</li>
                </ul>
            </div>
            <footer class="footer">
                <span>Page 10</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 11 — CANCELLATION / TUTORIALS / FACILITIES
        ========================================================= -->
        <section class="handbook-page" id="page-11">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>School Policies & Facilities</h2>

                <h3>On Cancellation of Classes</h3>
                <ol>
                    <li>Please take note of the following typhoon signals that will cause automatic cancellation/suspension:
                        <ul>
                            <li><strong>Signal No. 1</strong> — Suspension of Kindergarten Classes</li>
                            <li><strong>Signal No. 2</strong> — Suspension of Kindergarten and Elementary Classes</li>
                            <li><strong>Signal No. 3</strong> — Suspension of all classes</li>
                        </ul>
                        <p>There will be a make-up class on a Friday afternoon or an extension of classes for each day that a cancellation was made due to the occurrence of a typhoon to offset days when classes were cancelled.</p>
                        <p>Should there be no advisory on television or social media regarding typhoon signal warnings from PAGASA, the decision to cancel or suspend classes must come from the local government and be relayed to the local DepEd, which in turn will inform the School Head. CCALCI will send suspension/cancellation announcements through the GCs.</p>
                    </li>
                    <li>DepEd maintains that parents have the ultimate responsibility for determining whether their children should go to school, even if no order for cancellation/suspension has been issued, if they feel that travelling to or from school will place their children at risk.</li>
                </ol>
                <p class="note">Source: DepEd Order No. 43, s. 2012</p>

                <h3>On Tutorials</h3>
                <p>
                    CCALCI does not encourage pupils to be tutored. We believe that good instruction begets good
                    learning. However, on occasions that cannot be avoided, such as when a pupil has had a prolonged
                    illness and has missed most of the lessons or a pupil needs extra help from a tutor, parents may
                    ask for a tutorial session through the School Head. All transactions regarding tutorial fees should
                    pass through the Business Office. Tutorial sessions with CCA teachers should only be done at the
                    school premises.
                </p>

                <h3>CCALCI's Facilities</h3>
                <h4>A. Classrooms</h4>
                <p>
                    CCALCI has seven rooms used as classrooms. Each classroom has washing and toilet facilities.
                    The Kindergarten classrooms have learning areas with objects or toys which pupils,
                    as supervised by their teacher, can use or manipulate to further enrich their learning experiences.
                    Each classroom also has a small open space where they can hang out to dry their placemats,
                    aprons, hankies, projects, or place experiments or potted plants. Finally, each classroom has a
                    television for educational use.
                </p>

                <h4>B. Library</h4>
                <p>
                    This is a haven for kids whose love for books has been nurtured at home. A specific time is set
                    for every class to have library time at least an hour each week. Books can be borrowed from and
                    returned to the designated school librarian on the due date. Each pupil is to fill up the Library
                    Logbook every time he/she transacts at the library.
                </p>

                <h4>C. Science Room or Laboratory</h4>
                <p>
                    This area has all the basic materials needed in doing simple experiments. Extreme care should be
                    observed in using these materials as most of them are breakable. The Science Teachers are held
                    responsible for the care of laboratory materials.
                </p>

                <h4>D. The Playground</h4>
                <p>
                    A playground has been designated for pupils to play during their free or PE time especially for
                    Kindergarten pupils. The playground includes a mini-half basketball court, swing, slide,
                    see-saw, and a rocking steel bench.
                </p>

                <h4>E. Computer Lab</h4>
                <p>This is a place where pupils will have applications of lessons learned in their computer class.</p>
            </div>
            <footer class="footer">
                <span>Page 11</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 12 — FACILITIES CONTINUATION / CURFEW
        ========================================================= -->
        <section class="handbook-page" id="page-12">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Facilities & Curfew Hours</h2>

                <h3>CCALCI's Facilities — Continued</h3>

                <h4>F. Industrial Arts Room</h4>
                <p>
                    This is where Grades 5 and Grade 6 pupils have their carpentry and electrical works as indicated
                    in their EPP or TLE classes.
                </p>

                <h4>G. Locker Area</h4>
                <p>
                    This is where pupils each day can keep their things for safekeeping. Each locker can be rented
                    at Php 500.00 for the whole school year. Lock and key are to be provided by the pupil.
                </p>

                <h4>H. Home Economics Room</h4>
                <p>
                    This is for the use of EPP and TLE classes. This is where pupils will learn to keep house, cook,
                    bake, set the table, and sew. It has the following: piano, sala set, sewing machine, dining table,
                    television, gas range with oven, bedroom, and restroom.
                </p>

                <h4>I. Canteen</h4>
                <p>
                    The school canteen is a place where our feeding program is daily met. Daily nourishment is
                    prepared in the school canteen to meet a growing child's nutritional needs.
                </p>

                <div class="event-grid">
                    <div class="event"><b>Week 1 and Week 3</b>Monday: choice of bread/biscuit and milk<br>Tuesday: sopas with egg and veggies<br>Wednesday: moruya and calamansi juice<br>Thursday: pancit<br>Friday: champorado; starting on the first Friday of the second month, every Friday includes a meal of rice and vegetable.</div>
                    <div class="event"><b>Week 2 and Week 4</b>Monday: pancit molo<br>Tuesday: spaghetti<br>Wednesday: chicken sotanghon<br>Thursday: hotcake and juice<br>Friday: veggie meal.</div>
                </div>

                <p><strong>Note:</strong> Please inform your child's Class Adviser if your child has an allergy to any food. The canteen also offers lunch and other healthy snacks which may be bought at a reasonable price.</p>

                <h4>J. Counseling Area</h4>
                <p>
                    This is where consultation and/or conferences are done with pupils or parents who have complaints
                    and those with violations of school rules or regulations. It is also where disciplinary suspensions
                    take place.
                </p>

                <h4>K. Clinic</h4>
                <p>The clinic is situated just next to the Counseling Area. It contains fixtures for pupils who feel ill and/or are undergoing first aid:</p>
                <ul>
                    <li>A bed complete with a clean pillow and linen</li>
                    <li>Oxygen tank</li>
                    <li>First aid cabinet</li>
                    <li>Table, fan, and a mini rocking chair</li>
                </ul>

                <h4>L. Business Office</h4>
                <p>
                    The Business Office is where important records or documents are processed and kept. Financial
                    transactions are done here. Scheduled appointments or consultations with teachers or administration
                    also take place here.
                </p>
                <p><strong>Note:</strong> Always ask for a receipt every time payment is made, and please keep it for future reference.</p>

                <h4>M. School Grounds</h4>
                <p>
                    This area is for activities that require a general assembly of all pupils, parents, teachers, and/or
                    staff. It has a flagpole and an elevated stage which can be used during school-related activities
                    like outdoor games, camping, and workshops or seminars. It may also be a parking area if the need arises.
                </p>

                <h3>On Curfew Hours</h3>
                <ol>
                    <li>The school premises are open at 6:30 a.m. and closed at 5:30 p.m. It is closed on Saturdays and Sundays unless make-up classes or school-sponsored activities are held.</li>
                    <li>No student should stay in the campus after curfew time for meetings, rehearsals, class projects, and the like.</li>
                    <li>All classrooms and school gates will be locked immediately by 6:00 p.m.</li>
                </ol>
            </div>
            <footer class="footer">
                <span>Page 12</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 13 — SCHOOL ACTIVITIES / ORGANIZATIONS
        ========================================================= -->
        <section class="handbook-page" id="page-13">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>School Sponsored Activities & Organizations</h2>

                <h3>On School Sponsored Activities</h3>
                <p>
                    For every month in the whole school year, CCALCI has a corresponding event to celebrate.
                    Each event has an activity or activities that will provide a chance for all pupils to:
                </p>
                <ul>
                    <li>develop and showcase their God-given talents and/or abilities;</li>
                    <li>enhance their self-confidence in front of people;</li>
                    <li>encourage camaraderie among themselves;</li>
                    <li>discover their innate leadership skills;</li>
                    <li>improve their academic grades as participation in each activity will provide a follow-up on the different skills learned in the classroom and be part of the pupils' performance grades in the different learning areas; and</li>
                    <li>glorify God in everything that they do.</li>
                </ul>

                <h4>Monthly Themed Celebrations</h4>
                <div class="event-grid">
                    <div class="event"><b>August</b>Buwan ng Kasarinlan — Filipino, Mother Tongue, MAPEH, Araling Panlipunan, ESP</div>
                    <div class="event"><b>January</b>Bible and ESP Month — Bible, English, Filipino, AP, ESP, MAPEH</div>
                    <div class="event"><b>September</b>Math, Science & Entrepreneur Month — Math, EPP/TLE, Science, English, Bible</div>
                    <div class="event"><b>February</b>English & National Arts Month — English, Arts, Bible, EPP/TLE</div>
                    <div class="event"><b>October</b>Global & Environmental Month — Bible, English, AP, ESP, MAPEH, Computer, Math, Science</div>
                    <div class="event"><b>March</b>King & Queen of Hearts / All Learning Area, Arts, Sports & Technology Fest — PE, Health, EPP/TLE</div>
                    <div class="event"><b>November</b>Reading & Book Month — Filipino, Mother Tongue, ESP, English, Health</div>
                    <div class="event"><b>May</b>Scouting Month — AP, MAPEH, Bible</div>
                    <div class="event"><b>December</b>Christmas & Music Festival Month — Bible, MAPEH, ESP, Filipino, Mother Tongue</div>
                    <div class="event"><b>June</b>Appreciation Month</div>
                </div>

                <p class="note">
                    Indicated in the parentheses are the corresponding subjects or learning areas that will be reflected
                    in the performance grades for each monthly activity.
                </p>

                <h3>Some Reminders on School Activities</h3>
                <ul>
                    <li>At least during the first Friday of the month, a meeting is held among teachers to discuss the details regarding the activities for the month's celebration. Results of the planning are posted on the school's bulletin and disseminated to parents/guardians via the different GCs on Messenger.</li>
                    <li>All school activities are part of each pupil's educational experience. Therefore, attendance is a must for pupils of CCALCI in every activity.</li>
                    <li>Culminating activities for the month, including the Thanksgiving Day Service and awarding of winners in the different competitions, are done on the last Friday of the month.</li>
                    <li>Activity fees collected are to be used in these activities.</li>
                </ul>

                <h3>On School Organizations</h3>
                <p>The following are CCALCI's approved and/or DepEd-required organizations:</p>

                <h4>A. Parents and Teachers' Fellowship (PTF)</h4>
                <p>
                    PTF is CCALCI's fellowship of Parents and Teachers who will meet four times during the School
                    Year on Orientation Day and Card Giving Days for the 1st, 2nd, and 3rd Quarter.
                </p>

                <h4>B. Child Protection Committee</h4>
                <p>The committee shall be comprised of the following:</p>
                <ul>
                    <li>Chairperson — Administrator/School Head</li>
                    <li>Vice-Chairperson — Parent Representative</li>
                </ul>
            </div>
            <footer class="footer">
                <span>Page 13</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 14 — ORGANIZATIONS / GRADING
        ========================================================= -->
        <section class="handbook-page" id="page-14">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>School Organizations & Grading System</h2>

                <h3>On School Organizations — Continued</h3>

                <h4>B. Child Protection Committee — Continued</h4>
                <p>
                    Members include representatives of the CCALCI faculty and staff, a representative from the
                    Barangay Council, and a pupil representative. The committee will convene to formulate a policy
                    for the benefit of the pupils of CCALCI in consonance with existing DepEd policy. The committee
                    shall also convene as the need arises.
                </p>

                <h4>C. Council of Students (COS)</h4>
                <p>
                    Council of Students is an organization of the student body and shall consist of:
                </p>
                <div class="two-col">
                    <div class="info-card">
                        <strong>Officers</strong>
                        <ul>
                            <li>President</li>
                            <li>Vice-President</li>
                            <li>Secretary</li>
                            <li>Treasurer</li>
                            <li>P.R.O. — one representative from each level</li>
                            <li>Adviser — CCALCI Teacher</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <p>
                            COS stands for the student body's cause for a cause. The officers shall be voted through a normal
                            election process after a brief campaign period and the council's officers shall be guided by a
                            teacher adviser.
                        </p>
                    </div>
                </div>

                <h4>D. School Paper</h4>
                <p>
                    A mini-school paper provides a venue for pupils who have skills or talents in drawing, photography,
                    and writing. This will be printed out or published once a year and released at the end of the school
                    year. The school paper shall be named <strong>“The Word.”</strong>
                </p>

                <h4>E. Scouting</h4>
                <p>
                    This is a DepEd-approved organization that seeks to develop certain skills among its members as
                    well as character, self-reliance, and usefulness to others and the community. The different scouts
                    are Boy Scout, Kab Scout, Kid Scout, Girl Scout, Star Scout, and Twinkler.
                </p>

                <h4>F. Music Club</h4>
                <p>This club aims to help improve individual skills in singing and enhance love for music.</p>

                <h4>G. Dance Club</h4>
                <p>This aims to improve the physical fitness, self-confidence, and attitude of its members.</p>

                <h4>H. Art Club</h4>
                <p>
                    This club desires to develop art skills, cultivate positive values, encourage enjoyment, and sharing
                    of skills in arts among its members.
                </p>

                <h4>I. Speech and Teatro Club</h4>
                <p>
                    This club provides an opportunity and a supportive environment to improve public speaking,
                    communication, leadership skills, and acting talents with confidence and humility for the glory of God.
                </p>

                <h3>Grading System</h3>

                <h4>A. Examinations</h4>
                <p>
                    Kindergarten and Grades 1–6 pupils will have their assessments and examinations every quarter.
                    Kindergarten progress report cards and Early Childhood Development (ECD) checklists are provided
                    quarterly so parents can monitor their child's development in personal, social, psychomotor,
                    spiritual, and cognitive areas.
                </p>

                <h4>B. Classroom Assessment</h4>
                <p>
                    Classroom assessment is an ongoing process of identifying, gathering, organizing, and interpreting
                    quantitative and qualitative information about what learners know and can do. It provides feedback
                    to learners and their parents about their learning progress and measures achievement of competencies.
                </p>

                <h4>C. Grading System</h4>
                <p>
                    The K–12 Basic Education Curriculum grading system is to be used by CCALCI as mandated by DepEd.
                    The K to 12 Basic Education Program uses a standard- and competency-based grading system. All grades
                    will be based on the weighted raw score of the learners' summative output assessments.
                </p>
                <p>
                    The minimum grade needed to pass a specific learning area is 60, which is transmuted to 75 in the
                    report card. The lowest mark that can appear on the report card is 60 for Quarterly Grades and Final Grades.
                </p>
                <p>
                    Pupils who failed in three or more subjects will repeat the grade/level. Pupils who failed in one or
                    two learning areas will have to enroll in a summer class for remediation purposes.
                </p>
            </div>
            <footer class="footer">
                <span>Page 14</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 15 — GRADING COMPUTATION
        ========================================================= -->
        <section class="handbook-page" id="page-15">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Grading System — Computation</h2>

                <h3>For Kindergarten</h3>
                <p>
                    At the end of every quarter, the development or growth of Kindergarten pupils shall be described
                    in the progress report card and Early Childhood Development (ECD) Checklist based on the outcome
                    of their output such as writing samples, accomplished activity sheets, artworks, oral exercises,
                    and performances in the different personal areas or skills: academics, social, emotional,
                    psychomotor, spiritual, and practical life areas.
                </p>

                <div class="info-card" style="margin-bottom: 1.5rem;">
                    <strong>Kindergarten Progress Rating Descriptors</strong>
                    <ul>
                        <li><strong>B (Beginning)</strong> — Rarely demonstrates the skills or participates in class</li>
                        <li><strong>D (Developing)</strong> — Progressing continuously; demonstrates skills with assistance</li>
                        <li><strong>C (Consistent)</strong> — Always participating and performing tasks independently or advanced in some aspects</li>
                    </ul>
                </div>

                <h3>Academic Growth Grading Equivalent</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Equivalent</th>
                                <th>Grade</th>
                                <th>Equivalent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>A+</td><td>98–100</td><td>B</td><td>84–86</td></tr>
                            <tr><td>A</td><td>95–97</td><td>B-</td><td>81–83</td></tr>
                            <tr><td>A-</td><td>90–94</td><td>C+</td><td>79–80</td></tr>
                            <tr><td>B+</td><td>87–89</td><td>C</td><td>77–78</td></tr>
                            <tr><td>B</td><td>84–86</td><td>C-</td><td>75–76</td></tr>
                            <tr><td>D</td><td>Failed</td><td></td><td></td></tr>
                        </tbody>
                    </table>
                </div>

                <h3>For Grades 1–6</h3>
                <p>
                    Grade School pupils are graded on Written Work, Performance Tasks, and Quarterly Assessment every
                    quarter. These three are given specific weights that vary according to the nature of the learning area.
                </p>
                <p>
                    In a grading period, there is one Quarterly Assessment, but there should be instances for students
                    to produce Written Work and to demonstrate what they know and can do through Performance Tasks.
                    There is no required number of Written Work and Performance Tasks, but these must be spread out
                    over the quarter and used to assess learners' skills after each unit has been taught.
                </p>

                <h3>Steps in Computing Subject Grades for Each Quarter</h3>
                <ol>
                    <li><strong>Step 1:</strong> Grades from all student work are added up. This results in the total score for each component: Written Work, Performance Tasks, and Quarterly Assessment. Raw scores from each component have to be converted to a Percentage Score.</li>
                    <li><strong>Step 2:</strong> The sum for each component is converted to the Percentage Score. Divide the raw score by the highest possible score, then multiply the quotient by 100%.</li>
                    <li><strong>Step 3:</strong> Percentage Scores are then converted to Weighted Scores to show the importance of each component in promoting learning in the different subjects. The Percentage Score is multiplied by the weight of the component.</li>
                </ol>

                <div class="info-card">
                    <strong>Percentage Score (PS)</strong><br>
                    Learner's total raw score ÷ Highest possible score × 100%
                </div>
            </div>
            <footer class="footer">
                <span>Page 15</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 16 — GRADING COMPUTATION CONTINUED
        ========================================================= -->
        <section class="handbook-page" id="page-16">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Grading System — Continued</h2>

                <h3>Weight of the Components for Grades 1–6</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Component</th>
                                <th>Weight</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Written Work</td><td>20%</td></tr>
                            <tr><td>Performance Tasks</td><td>50%</td></tr>
                            <tr><td>Quarterly Assessment</td><td>30%</td></tr>
                        </tbody>
                    </table>
                </div>

                <p>
                    The weights are used to show the importance of each component in promoting learning in the different subjects.
                </p>

                <ol start="4">
                    <li><strong>Step 4:</strong> The sum of Weighted Scores in each component is the Initial Grade. The Initial Grade will be transmuted using the given transmutation table to get the Quarterly Grade (QG).</li>
                    <li><strong>Step 5:</strong> The Quarterly Grade for each learning area is written in the report card of the pupil.</li>
                </ol>

                <h3>D. Computation at the End of the School Year</h3>

                <h4>For Kindergarten</h4>
                <p>
                    There are no numerical grades in Kindergarten. Descriptions of the learners' progress in the various
                    learning areas are represented using letters with corresponding grading equivalents. The General
                    Average is the sum of all final grades divided by the total number of learning areas. Each learning
                    area has equal weight.
                </p>

                <h4>For Grade School</h4>
                <p>
                    For MAPEH, individual grades are given to each area, namely Music, Arts, Physical Education, and Health,
                    then the average for these represents the quarter grade for MAPEH. The final grade for MAPEH is the
                    average of the quarterly grades in the four areas.
                </p>

                <div class="info-card">
                    <strong>Final Grade by Learning Area</strong><br>
                    (Term 1 Grade + Term 2 Grade + Term 3 Grade) ÷ 3
                </div>

                <p>
                    The General Average (GWA) is computed by dividing the sum of all final grades across all subjects by the total number of
                    learning areas / subjects. Each learning area has equal weight.
                </p>

                <div class="info-card">
                    <strong>General Average (GWA)</strong><br>
                    Sum of Final Grades Across All Subjects ÷ Total Number of Subjects in Grade Level
                </div>

                <p>
                    For Grades 1–6, grades in Writing are not to be included in the final averaging but will be considered
                    in the Honor System. Grades in Writing will be in letters using the descriptors shown in the table below.
                    For Grades 4–6, grades in computer are reflected in EPP or TLE.
                </p>

                <p>
                    The Final Grade in each learning area and Final General Average are reported as whole numbers and
                    are automatically rounded off.
                </p>

                <h3>Descriptors, Grading Scale, and Remarks for Grade School</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Descriptor</th>
                                <th>Grading Scale</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Outstanding</td><td>90–100</td><td>Outstanding</td></tr>
                            <tr><td>Very Satisfactory</td><td>85–89</td><td>Very Satisfactory</td></tr>
                            <tr><td>Satisfactory</td><td>80–84</td><td>Satisfactory</td></tr>
                            <tr><td>Fairly Satisfactory</td><td>75–79</td><td>Fairly Satisfactory</td></tr>
                            <tr><td>Did Not Meet Expectations</td><td>Below 75</td><td>Did Not Meet Expectations</td></tr>
                        </tbody>
                    </table>
                </div>

                <p class="note">Source: DepEd Order No. 8, s. 2015</p>
            </div>
            <footer class="footer">
                <span>Page 16</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 17 — HONORS AND AWARDS
        ========================================================= -->
        <section class="handbook-page" id="page-17">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Honors and Awards</h2>

                <h3>I. Quarterly Special and Academic Excellence Awards</h3>
                <p>
                    Each quarter, CCALCI will recognize the consistent demonstration of specific values or skills
                    and/or exemplary academic effort of pupils through the awarding of certificates or ribbons.
                    Parents of pupils with Honors, High Honors, and Highest Honors will be recognized on Card Giving
                    Day for each quarter.
                </p>

                <h3>A. For Kindergarten</h3>
                <ol>
                    <li>Performance Awards in Communication or Self-Expression, Literacy, Numeracy, Performing Arts, Physical Agility, Science, Self-Care, and Visual Arts.</li>
                    <li>Conduct Awards such as being active, cheerful, friendly, gentle, etc.</li>
                    <li>Recognition for Perfect Attendance with Punctuality.</li>
                </ol>

                <h3>B. For Grades 1–6</h3>
                <ol>
                    <li>Performance Awards</li>
                    <li>Conduct Awards</li>
                    <li>Recognition for Perfect Attendance with Punctuality</li>
                    <li>
                        The Award for Academic Excellence within the quarter is given to learners who have attained an
                        average of at least 90 and have no grades below 83 in any learning area, have a descriptor of O
                        or Outstanding in Writing, and have at least a marking of SO or Sometimes Observed on Learner's
                        Observed Values.
                    </li>
                </ol>

                <h3>Academic Excellence Award</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Award</th>
                                <th>Average Grade per Quarter</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>With Highest Honors</td><td>98–100</td></tr>
                            <tr><td>With High Honors</td><td>95–97</td></tr>
                            <tr><td>With Honors</td><td>90–94</td></tr>
                        </tbody>
                    </table>
                </div>

                <h2>II. At the End of the School Year</h2>

                <h3>A. For Kindergarten</h3>

                <h4>1. Biblical Character Award</h4>
                <p>
                    CCALCI gives due recognition to pupils who have shown exemplary characteristics as embodied by
                    certain Biblical Characters who had raised the bar of excellence for a specific character or attitude.
                </p>

                <div class="two-col">
                    <div class="info-card"><strong>Character Awards</strong>
                        <ul>
                            <li>Abraham Award — Faithfulness</li>
                            <li>Moses Award — Leadership</li>
                            <li>Esther/David Award — Courage</li>
                            <li>Ruth Award — Kindness</li>
                            <li>Little Lad Award — Generosity</li>
                        </ul>
                    </div>
                    <div class="info-card"><strong>Character Awards</strong>
                        <ul>
                            <li>Samuel Award — Love of God's Word</li>
                            <li>Joseph Award — Physical Appearance</li>
                            <li>Timothy Award — Affection</li>
                            <li>Daniel Award — Prayerfulness</li>
                            <li>Jacob Award — Perseverance</li>
                        </ul>
                    </div>
                </div>

                <h4>2. Academic Excellence Award</h4>
                <ul>
                    <li><strong>Gold Medal</strong> for Most Outstanding Performance during the School Year — at least a final average rating of A+ with no final rating below A in any learning area.</li>
                    <li><strong>Silver Medal</strong> for Outstanding Performance during the School Year — at least a final average rating of A with no final rating below B+ in any learning area.</li>
                    <li><strong>Bronze Medal</strong> for Honorable Achievement during the School Year — at least a final average rating of A- with no final rating below B in any learning area.</li>
                </ul>
            </div>
            <footer class="footer">
                <span>Page 17</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 18 — AWARDS CONTINUED
        ========================================================= -->
        <section class="handbook-page" id="page-18">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Honors and Awards — Continued</h2>

                <div class="note">
                    Awards are listed and announced in alphabetical order per DepEd Order No. 018, Series 2021.
                </div>

                <h3>For Kindergarten — Continued</h3>
                <h4>3. Special Awards</h4>
                <p>
                    These awards are given to recognize learners who have exhibited exemplary skills and achievement
                    in each learning area or ability.
                </p>

                <h4>4. Kindergarten Model Pupil Award</h4>
                <p>
                    The Model Pupil Award for Kindergarten is given to a Kindergarten pupil who has shown exemplary
                    character and excellence in all areas as Jesus Christ embodied in Luke 2:52.
                </p>

                <h4>5. Special Recognition</h4>
                <p>
                    This is given to learners who have represented CCALCI or won at the district, division, national,
                    regional, or international levels.
                </p>

                <h3>B. For Grades 1–6</h3>
                <ol>
                    <li><strong>Biblical Character Award</strong> — see “For Kindergarten.”</li>
                    <li><strong>Academic Excellence Award</strong></li>
                </ol>

                <p>
                    At the end of the school year, the Academic Excellence Award is given to learners from Grades
                    1 to 6 who have attained a General Average of at least 90 with no final grade below 83 in any
                    learning area, have a descriptor of O or Outstanding in Writing, and have at least a marking of
                    SO or Sometimes Observed on Learner's Observed Values.
                </p>

                <ol start="3">
                    <li>
                        <strong>Award for Outstanding Performance in Specific Learning Areas</strong> — given to recognize
                        learners who have exhibited exemplary skills and achievement in each learning area by gaining
                        the highest final rating in his/her class.
                    </li>
                    <li><strong>Special Recognition</strong> — see “For Kindergarten.”</li>
                    <li>
                        <strong>Model Pupil of the Class Award</strong> — given to a pupil who has shown exemplary character
                        and excellence in all areas as Jesus Christ embodied in Luke 2:52.
                    </li>
                </ol>

                <h3>For Grade 6 Only</h3>
                <p>
                    The following additional awards are awarded only to candidates on Graduation Day.
                </p>

                <div class="two-col">
                    <div class="info-card"><strong>Loyalty Award</strong><p>Given to pupils who have been with the institution from Kindergarten to Grade 6.</p></div>
                    <div class="info-card"><strong>Athlete of the Year Award</strong><p>Given to a Grade 6 pupil who has participated or shown exemplary performance in sports competitions inside or outside the campus.</p></div>
                    <div class="info-card"><strong>Cultural Award</strong><p>Given to a Grade 6 pupil who has won the most number of performing arts awards in or out of campus competitions.</p></div>
                    <div class="info-card"><strong>Campus Journalism Award</strong><p>Given to a Grade 6 pupil who has shown exemplary writing skills and service as a staffer of the school paper, “The WORD,” and/or joined competitions.</p></div>
                    <div class="info-card"><strong>Eloquence Award</strong><p>Given to a Grade 6 pupil who has shown exemplary public speaking skills in or out of the campus.</p></div>
                    <div class="info-card"><strong>Handiwork Award</strong><p>Given to a Grade 6 pupil who has shown diligence and outstanding skills in using his/her hands to plant, produce art or handicrafts, cook meals, carpentry, and other by-products of the skills of the hands.</p></div>
                </div>
            </div>
            <footer class="footer">
                <span>Page 18</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

        <!-- =========================================================
             PAGE 19 — GRADE 6 AWARDS / QUALIFICATIONS
        ========================================================= -->
        <section class="handbook-page" id="page-19">
            <header class="page-top">
                <span>CHRIST CENTERED ACADEMY OF LIPA CITY INC.</span>
                <span>STUDENT HANDBOOK</span>
            </header>

            <div class="page-content">
                <h2>Grade 6 Awards & Qualifications</h2>

                <div class="two-col">
                    <div class="info-card"><strong>Young Mathematician and Scientist Awards</strong><p>Given to pupils who have shown very active participation in activities related to Math and Science in and out of campus and maintained a grade of at least 85 in these learning areas during the four quarters.</p></div>
                    <div class="info-card"><strong>Techno Whiz Award</strong><p>Given to a Grade 6 pupil who has shown exemplary skills in manipulating technology such as in computer and robotics and who may have joined in or out of campus competitions.</p></div>
                    <div class="info-card"><strong>Entrepreneur of the Year Award</strong><p>Given to a Grade 6 pupil who has shown passion and skills in entrepreneurial activities in and out of campus.</p></div>
                    <div class="info-card"><strong>COS Award</strong><p>Given to a Grade 6 pupil who has demonstrated exemplary skill in motivating others and organizing projects that have significantly contributed to the betterment of the school and/or community as President of the Council of Students of CCALCI.</p></div>
                    <div class="info-card"><strong>Outstanding Artist Award</strong><p>Given in recognition of outstanding achievement in the arts.</p></div>
                    <div class="info-card"><strong>Outstanding Boy Scout</strong><p>Given to the most outstanding Boy Scout of the School Year.</p></div>
                    <div class="info-card"><strong>Outstanding Girl Scout</strong><p>Given to the most outstanding Girl Scout of the School Year.</p></div>
                </div>

                <h3>To Qualify in Any of These Awards</h3>
                <ol>
                    <li>Have no failing grades in any of the learning areas.</li>
                    <li>Have not committed any offense punishable by suspension or higher sanction according to the School Handbook and child protection policies in the current school year.</li>
                    <li>Be a class officer or an active member/officer of any recognized school club, team, or organization, except for the Loyalty Award.</li>
                </ol>

                <div class="quote">
                    “And Jesus grew in wisdom and stature, and in favor with God and men.” — Luke 2:52
                </div>

                <div class="info-card">
                    <strong>End of Student Handbook</strong>
                    <p>
                        Christ Centered Academy of Lipa City Inc. continues to encourage every pupil to grow in
                        wisdom, stature, and favor with God and men, while developing character, skills, service,
                        and excellence.
                    </p>
                </div>
            </div>

            <footer class="footer">
                <span>Page 19</span>
                <span>© 2024 Christ Centered Academy of Lipa City Inc.</span>
            </footer>
        </section>

    </main>
</div>

<script>
    /*
     * Create one SVG connector line.
     */
    function createLine(svg, x1, y1, x2, y2) {
        const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
        line.setAttribute("x1", x1);
        line.setAttribute("y1", y1);
        line.setAttribute("x2", x2);
        line.setAttribute("y2", y2);
        line.setAttribute("class", "connector");
        svg.appendChild(line);
    }

    /*
     * Helpers for coordinates
     */
    function centerX(element, chartRect) {
        const rect = element.getBoundingClientRect();
        return rect.left - chartRect.left + rect.width / 2;
    }

    function centerY(element, chartRect) {
        const rect = element.getBoundingClientRect();
        return rect.top - chartRect.top + rect.height / 2;
    }

    function topY(element, chartRect) {
        const rect = element.getBoundingClientRect();
        return rect.top - chartRect.top;
    }

    function bottomY(element, chartRect) {
        const rect = element.getBoundingClientRect();
        return rect.bottom - chartRect.top;
    }

    /*
     * Draw organizational chart connectors.
     */
    function drawOrganizationLines() {
        const chart = document.getElementById("organizationChart");
        const svg = document.getElementById("connectorLayer");

        if (!chart || !svg) {
            return;
        }

        /* Clear existing lines */
        svg.innerHTML = "";

        /* Chart dimensions */
        const chartRect = chart.getBoundingClientRect();
        if (chartRect.width === 0 || chartRect.height === 0) {
            return;
        }

        svg.setAttribute("width", chartRect.width);
        svg.setAttribute("height", chartRect.height);
        svg.setAttribute("viewBox", `0 0 ${chartRect.width} ${chartRect.height}`);

        /* Elements */
        const consultant = document.getElementById("consultant");
        const board = document.getElementById("board");
        const presidentAdmin = document.getElementById("presidentAdmin");
        const vpSchoolHead = document.getElementById("vpSchoolHead");
        const secretary = document.getElementById("secretary");
        const auditor = document.getElementById("auditor");
        const treasurer = document.getElementById("treasurer");
        const administrator = document.getElementById("administrator");
        const schoolHead = document.getElementById("schoolHead");
        const lowerSection = document.getElementById("lowerSection");

        if (!consultant || !board || !presidentAdmin || !vpSchoolHead || !secretary || !auditor || !treasurer || !administrator || !schoolHead || !lowerSection) {
            return;
        }

        /* CONSULTANT → BOARD */
        createLine(
            svg,
            consultant.getBoundingClientRect().right - chartRect.left,
            centerY(consultant, chartRect),
            board.getBoundingClientRect().left - chartRect.left,
            centerY(board, chartRect)
        );

        /* BOARD → PRESIDENT / SCHOOL ADMINISTRATOR */
        createLine(
            svg,
            board.getBoundingClientRect().right - chartRect.left,
            centerY(board, chartRect),
            presidentAdmin.getBoundingClientRect().left - chartRect.left,
            centerY(presidentAdmin, chartRect)
        );

        /* BOARD → MEMBERS */
        const members = [vpSchoolHead, secretary, auditor, treasurer];
        const boardBottom = bottomY(board, chartRect);
        const firstMemberTop = topY(secretary, chartRect);
        const boardCenterX = centerX(board, chartRect);
        const memberCenters = members.map(item => centerX(item, chartRect));
        const memberLineY = firstMemberTop - 14;

        /* Board → vertical */
        createLine(
            svg,
            boardCenterX,
            boardBottom,
            boardCenterX,
            memberLineY
        );

        /* Horizontal member line */
        createLine(
            svg,
            Math.min(...memberCenters),
            memberLineY,
            Math.max(...memberCenters),
            memberLineY
        );

        /* Horizontal line → members */
        members.forEach(memberElement => {
            createLine(
                svg,
                centerX(memberElement, chartRect),
                memberLineY,
                centerX(memberElement, chartRect),
                topY(memberElement, chartRect)
            );
        });

        /* MEMBERS → SCHOOL ADMINISTRATOR */
        const memberBottom = bottomY(secretary, chartRect);
        const adminTop = topY(administrator, chartRect);
        const adminCenterX = centerX(administrator, chartRect);

        createLine(
            svg,
            adminCenterX,
            memberBottom,
            adminCenterX,
            adminTop
        );

        /* ADMINISTRATOR → SCHOOL HEAD */
        createLine(
            svg,
            centerX(administrator, chartRect),
            bottomY(administrator, chartRect),
            centerX(schoolHead, chartRect),
            topY(schoolHead, chartRect)
        );

        /* SCHOOL HEAD → LOWER ORGANIZATION (4 COLUMNS) */
        const colAdvisers = document.getElementById("colAdvisers");
        const colOrganizations = document.getElementById("colOrganizations");
        const colServices = document.getElementById("colServices");
        const colOperations = document.getElementById("colOperations");
        const columns = [colAdvisers, colOrganizations, colServices, colOperations].filter(Boolean);

        if (columns.length > 0) {
            const schoolHeadBottom = bottomY(schoolHead, chartRect);
            const lowerColumnsTop = Math.min(...columns.map(col => topY(col, chartRect)));
            const lowerLineY = schoolHeadBottom + (lowerColumnsTop - schoolHeadBottom) / 2;
            const columnCenters = columns.map(col => centerX(col, chartRect));

            /* School Head → vertical drop to lower horizontal line */
            createLine(
                svg,
                centerX(schoolHead, chartRect),
                schoolHeadBottom,
                centerX(schoolHead, chartRect),
                lowerLineY
            );

            /* Horizontal line across columns */
            createLine(
                svg,
                Math.min(...columnCenters),
                lowerLineY,
                Math.max(...columnCenters),
                lowerLineY
            );

            /* Drops to each column */
            columns.forEach(col => {
                const colCenter = centerX(col, chartRect);
                createLine(
                    svg,
                    colCenter,
                    lowerLineY,
                    colCenter,
                    topY(col, chartRect)
                );
            });
        }
    }

    function refreshOrganizationChart() {
        requestAnimationFrame(drawOrganizationLines);
    }

    /* Initial loads and resize */
    window.addEventListener("load", refreshOrganizationChart);
    window.addEventListener("resize", refreshOrganizationChart);
    document.addEventListener("DOMContentLoaded", () => {
        refreshOrganizationChart();
        setTimeout(refreshOrganizationChart, 300);
        setTimeout(refreshOrganizationChart, 1000);

        if (window.ResizeObserver) {
            const chart = document.getElementById("organizationChart");
            if (chart) {
                new ResizeObserver(refreshOrganizationChart).observe(chart);
            }
        }
    });

    /* Quick jump select handler */
    document.getElementById("pageJumpSelect")?.addEventListener("change", function () {
        const targetId = this.value;
        const target = document.querySelector(targetId);
        if (target) {
            target.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    });

    /* Smooth navigation for all anchor links */
    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener("click", event => {
            const targetId = link.getAttribute("href");
            if (!targetId || targetId === "#") return;
            const target = document.querySelector(targetId);
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: "smooth", block: "start" });
        });
    });
</script>
@endsection
