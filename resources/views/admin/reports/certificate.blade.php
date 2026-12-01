@extends('layouts.dashboard')

@section('title', 'Official Document - ' . ($documentRequest->student?->full_name ?? 'Student'))
@section('page_title', 'Official Registrar Document')

@section('content')
@php
    $student = $documentRequest->student;
    $docType = $documentRequest->documentType;
    $docName = $docType?->name ?? 'Official Document';
    $docLower = strtolower($docName);
    $fullName = strtoupper(trim(($student?->first_name ?? '') . ' ' . ($student?->middle_name ? $student->middle_name . ' ' : '') . ($student?->last_name ?? '')));
    $schoolYearName = trim($schoolYearName ?? '');
    $syDisplay = preg_replace('/(\d{4})\s*[-– ]\s*(\d{4})/', '$1–$2', $schoolYearName);
    if ($syDisplay === '') {
        $syDisplay = '___________________';
    }

    $rawPurpose = trim($documentRequest->purpose ?? '');
    if ($rawPurpose === '') {
        $purposePhrase = 'enrollment purpose only';
    } else {
        $cleanPurpose = preg_replace('/\s+purposes?$/i', '', $rawPurpose);
        $purposePhrase = strtolower($cleanPurpose) . ' purpose only';
    }

    $orNumber = $documentRequest->payment?->or_number;

    // Clean Grade Level without redundant "Grade" prefix
    $gradeRaw = $student?->grade_level ?? '';
    $gradeClean = trim(preg_replace('/^Grade\s*/i', '', $gradeRaw));
    if ($gradeClean === '') {
        $gradeClean = $gradeRaw ?: '—';
    }

    // Resolve Guardian / Parent info for enrollment certificate
    $guardianRelation = 'mother';
    $guardianName = '';
    if (!empty($student?->mother_profile['name'])) {
        $guardianName = strtoupper(trim($student->mother_profile['name']));
        $guardianRelation = 'mother';
    } elseif ($student?->parents && $student->parents->isNotEmpty()) {
        $mother = $student->parents->first(function ($p) {
            return strtolower($p->pivot->relationship ?? '') === 'mother';
        });
        if ($mother) {
            $guardianName = strtoupper(trim($mother->full_name));
            $guardianRelation = 'mother';
        } else {
            $firstParent = $student->parents->first();
            $guardianName = strtoupper(trim($firstParent->full_name));
            $rel = strtolower($firstParent->pivot->relationship ?? 'mother');
            $guardianRelation = in_array($rel, ['mother', 'father']) ? $rel : 'guardian';
        }
    } elseif (!empty($student?->guardian_name)) {
        $guardianName = strtoupper(trim($student->guardian_name));
        $rel = strtolower($student->guardian_relationship ?? 'guardian');
        $guardianRelation = in_array($rel, ['mother', 'father']) ? $rel : 'guardian';
    }

    // Formatted Dates
    $effectiveDate = $documentRequest->released_at ?? now();
    $dayOrdinal = $effectiveDate->format('jS');
    $monthName = $effectiveDate->format('F');
    $yearNumber = $effectiveDate->format('Y');
    $dateGivenText = trim($dayOrdinal . ' day of ' . $monthName . ', ' . $yearNumber);
    $issueDateShort = $effectiveDate->format('F d, Y');

    // Categorize Document Type
    if (str_contains($docLower, 'good moral')) {
        $docHeading = 'CERTIFICATE OF GOOD MORAL';
        $docKind = 'good_moral';
    } elseif (str_contains($docLower, 'enrollment') || str_contains($docLower, 'bonafide')) {
        $docHeading = 'CERTIFICATE OF ENROLLMENT';
        $docKind = 'enrollment';
    } elseif (str_contains($docLower, '137') || str_contains($docLower, 'sf10') || str_contains($docLower, 'permanent') || str_contains($docLower, 'transcript')) {
        $docHeading = 'OFFICIAL SF10 / FORM 137 TRANSMITTAL CERTIFICATION';
        $docKind = 'form137';
    } elseif (str_contains($docLower, 'transfer') || str_contains($docLower, 'dismissal') || str_contains($docLower, 'credential')) {
        $docHeading = 'CERTIFICATE OF TRANSFER CREDENTIAL';
        $docKind = 'transfer';
    } else {
        $docHeading = strtoupper($docName);
        $docKind = 'generic';
    }
@endphp

<style @nonce>
    @page {
        size: A4 portrait;
        margin: {{ $docKind === 'form137' ? '4mm 6mm' : '15mm 20mm' }};
    }

    /* Screen Preview Toolbar */
    .cca-cert-toolbar {
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #ffffff;
        padding: 14px 20px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(7, 23, 100, 0.05);
    }

    .cca-cert-stage {
        display: flex;
        justify-content: center;
        padding-bottom: 40px;
    }

    /* Document Sheet Container */
    .cca-doc-sheet {
        position: relative;
        width: 210mm;
        min-height: 297mm;
        background: #ffffff;
        box-sizing: border-box;
        padding: 20mm 20mm 20mm 20mm;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        display: flex;
        flex-direction: column;
        color: #000000;
        overflow: hidden;
    }

    /* Shared School Letterhead */
    .cert-letterhead {
        width: 100%;
        margin-bottom: 0;
    }

    .cert-letterhead-top {
        position: relative;
        width: 100%;
        min-height: 76px;
    }

    .cert-letterhead-logo {
        position: absolute;
        left: 0;
        top: 2px;
        width: 72px;
        height: 72px;
        object-fit: contain;
    }

    .cert-school-center {
        width: 100%;
        text-align: center;
    }

    .cert-school-name {
        margin: 0;
        font-size: 1.30rem;
        font-weight: 900;
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
        letter-spacing: -0.01em;
        line-height: 1.25;
    }

    .cert-school-addr {
        font-size: 0.90rem;
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
        margin: 2px 0 0 0;
        line-height: 1.3;
    }

    .cert-school-phone {
        font-size: 0.90rem;
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
        margin: 1px 0 0 0;
        line-height: 1.3;
    }

    .cert-school-motto {
        font-size: 0.76rem;
        color: #000000;
        font-style: italic;
        font-family: 'Times New Roman', Times, Georgia, serif;
        margin-top: 5px;
        text-align: center;
        line-height: 1.3;
    }

    .cert-good-moral-hr {
        border: 0;
        border-top: 1.8px solid #000000;
        margin: 12px 0 0 0;
        width: 100%;
    }

    /* Underline / Blank Form Filler */
    .cert-fill {
        display: inline-block;
        text-align: center !important;
        text-indent: 0 !important;
        letter-spacing: normal;
        white-space: nowrap;
        border-bottom: 1.5px solid #000000;
        padding: 0 4px;
        font-weight: 700;
        color: #000000;
        line-height: 1.15;
        vertical-align: baseline;
        box-sizing: border-box;
    }

    .cert-fill-name {
        min-width: 260px;
    }

    .cert-fill-grade {
        min-width: 55px;
    }

    .cert-fill-sy {
        min-width: 140px;
    }

    .cert-fill-date {
        min-width: 175px;
    }

    .cert-fill-guardian {
        min-width: 220px;
    }

    .nowrap {
        white-space: nowrap;
    }

    /* ─── GOOD MORAL SPECIFIC STYLES ─── */
    .cert-good-moral-doc {
        font-family: 'Times New Roman', Times, Georgia, serif;
        color: #000000;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .cert-good-moral-title {
        text-align: center;
        font-family: 'Times New Roman', Times, 'Bodoni MT', Didot, Georgia, serif;
        font-size: 1.55rem;
        font-weight: 900;
        color: #000000;
        letter-spacing: 0.10em;
        margin: 50px 0 38px 0;
        text-transform: uppercase;
    }

    .cert-good-moral-salutation {
        font-family: 'Times New Roman', Times, Georgia, serif;
        font-size: 1.05rem;
        font-weight: 700;
        color: #000000;
        margin-bottom: 28px;
        letter-spacing: 0.02em;
        text-align: left;
    }

    .cert-good-moral-para {
        font-family: 'Times New Roman', Times, Georgia, serif;
        font-size: 1.02rem;
        line-height: 2.05;
        text-align: justify;
        text-indent: 44px;
        margin: 0 0 20px 0;
        color: #000000;
    }

    .cert-good-moral-para-date {
        text-align: left !important;
    }

    .cert-good-moral-para-flush {
        text-indent: 0 !important;
        text-align: left !important;
    }

    .cert-good-moral-sig-wrap {
        margin-top: 85px;
        text-align: center;
    }

    .cert-good-moral-sig-name {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 1.05rem;
        font-weight: 900;
        color: #000000;
        letter-spacing: 0.02em;
    }

    .cert-good-moral-sig-title {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 0.95rem;
        color: #000000;
        margin-top: 3px;
    }

    .cert-good-moral-note {
        margin-top: auto;
        padding-top: 50px;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 0.88rem;
        color: #000000;
        text-align: left;
    }

    /* ─── ENROLLMENT SPECIFIC STYLES ─── */
    .cert-enrollment-doc {
        font-family: Arial, Helvetica, 'Segoe UI', sans-serif;
        color: #000000;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .cert-enrollment-title {
        text-align: center;
        font-family: Arial, Helvetica, 'Segoe UI', sans-serif;
        font-size: 1.55rem;
        font-weight: 900;
        color: #000000;
        letter-spacing: 0.02em;
        margin: 44px 0 36px 0;
        text-transform: uppercase;
    }

    .cert-enrollment-salutation {
        font-family: Arial, Helvetica, 'Segoe UI', sans-serif;
        font-size: 1.05rem;
        font-weight: 400;
        color: #000000;
        margin-bottom: 28px;
    }

    .cert-enrollment-para {
        font-family: Arial, Helvetica, 'Segoe UI', sans-serif;
        font-size: 1.05rem;
        line-height: 2.15;
        text-align: justify;
        margin: 0 0 24px 0;
        color: #000000;
    }

    .cert-enrollment-para-indent {
        text-indent: 44px;
    }

    .cert-enrollment-signatures {
        margin-top: 55px;
    }

    .cert-sig-lead {
        font-size: 0.98rem;
        color: #000000;
        margin-bottom: 30px;
    }

    .cert-sig-name-underline {
        font-size: 1.02rem;
        font-weight: 900;
        color: #000000;
        text-decoration: underline;
        text-underline-offset: 3px;
        letter-spacing: 0.02em;
    }

    .cert-sig-role {
        font-size: 0.94rem;
        color: #000000;
        margin-top: 3px;
    }

    .cert-enrollment-bottom-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 16px;
        margin-top: 30px;
    }

    .cert-enrollment-note {
        font-size: 0.88rem;
        color: #000000;
        padding-bottom: 4px;
    }

    /* Generic Fallback Styling */
    .cca-generic-doc {
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #1e293b;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .cca-generic-title {
        text-align: center;
        font-size: 1.4rem;
        font-weight: 800;
        color: #071764;
        letter-spacing: 1.2px;
        margin: 32px 0 24px 0;
        text-transform: uppercase;
    }

    .cca-sf10-table {
        width: 100%;
        border-collapse: collapse;
        margin: 18px 0 22px;
        font-size: 0.88rem;
    }

    .cca-sf10-table th,
    .cca-sf10-table td {
        border: 1px solid #94a3b8;
        padding: 8px 12px;
        text-align: left;
    }

    .cca-sf10-table th {
        background: #f1f5f9;
        color: #071764;
        font-weight: 700;
        width: 25%;
    }

    .cca-generic-signatories {
        margin-top: auto;
        padding-top: 30px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        text-align: center;
    }

    .cca-generic-sign-line {
        border-top: 1.5px solid #0f172a;
        padding-top: 6px;
        font-weight: 800;
        font-size: 0.92rem;
        color: #071764;
        text-transform: uppercase;
    }

    /* Print Formatting */
    @media print {
        body,
        .dashboard-wrapper,
        .dashboard-layout,
        .main-content,
        .content-body {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .sidebar,
        .topbar,
        .no-print,
        .cca-cert-toolbar {
            display: none !important;
        }

        .cca-cert-stage {
            padding: 0 !important;
            margin: 0 !important;
        }

        .cca-doc-sheet {
            box-shadow: none !important;
            width: 100% !important;
            min-height: auto !important;
            padding: 0 !important;
            margin: 0 !important;
            page-break-inside: avoid;
        }

        .sf10-wrapper {
            display: block !important;
            width: 100% !important;
            gap: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .sf10-sheet {
            box-shadow: none !important;
            border: none !important;
            width: 100% !important;
            min-height: auto !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .sf10-page-1 {
            page-break-after: always !important;
            break-after: page !important;
        }

        .sf10-page-2 {
            page-break-after: auto !important;
            break-after: auto !important;
        }
    }
</style>

{{-- Non-Printable Admin Toolbar --}}
<div class="cca-cert-toolbar no-print">
    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
        <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-secondary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
            Back to Document Queue
        </a>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="background: #eef2ff; color: #071764; font-weight: 800; font-size: 0.78rem; padding: 5px 12px; border-radius: 999px;">
                {{ $docName }}
            </span>
            <span style="background: #f1f5f9; color: #334155; font-weight: 700; font-size: 0.78rem; padding: 5px 12px; border-radius: 999px;">
                Tracking: #{{ $documentRequest->tracking_number }}
            </span>
            @if($orNumber)
                <span style="background: #ecfdf5; color: #047857; font-weight: 800; font-size: 0.78rem; padding: 5px 12px; border-radius: 999px; border: 1px solid #a7f3d0;">
                    Paid • OR #{{ $orNumber }}
                </span>
            @elseif((float) $documentRequest->fee_amount <= 0)
                <span style="background: #ecfdf5; color: #047857; font-weight: 700; font-size: 0.78rem; padding: 5px 12px; border-radius: 999px;">
                    Fee Exempt / ₱0.00
                </span>
            @endif
        </div>
    </div>

    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        @if($docKind === 'form137')
            <div class="no-print" style="display: inline-flex; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; margin-right: 6px;">
                <a href="#sf10-sheet-1" class="btn btn-sm" style="padding: 5px 12px; font-size: 0.78rem; text-decoration: none; font-weight: 700; background: #f8fafc; color: #071764; border-right: 1px solid #cbd5e1;">
                    Page 1 (Grades 1–4)
                </a>
                <a href="#sf10-sheet-2" class="btn btn-sm" style="padding: 5px 12px; font-size: 0.78rem; text-decoration: none; font-weight: 700; background: #f8fafc; color: #071764;">
                    Page 2 (Grades 5–6 &amp; Certification)
                </a>
            </div>
        @endif

        <button type="button" id="printCertificateBtn" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 800; padding: 8px 20px;">
            <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
            Print Official Document
        </button>
    </div>
</div>

{{-- Certificate Paper Stage --}}
<div class="cca-cert-stage">
    @if($docKind === 'form137')
        @include('partials.sf10_form', [
            'student' => $student,
            'documentRequest' => $documentRequest,
            'schoolYearName' => $schoolYearName,
            'dateGivenText' => $dateGivenText,
            'issueDateShort' => $issueDateShort,
            'fullName' => $fullName,
            'orNumber' => $orNumber,
            'docName' => $docName,
        ])
    @else
        <div class="cca-doc-sheet">

            {{-- ── 1. Shared Official Letterhead ── --}}
            <div class="cert-letterhead">
                <div class="cert-letterhead-top">
                    <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="cert-letterhead-logo">
                    <div class="cert-school-center">
                        <h1 class="cert-school-name">Christ Centered Academy of Lipa City Inc.</h1>
                        <div class="cert-school-addr">Purok 1, Inosluban, Lipa City, Batangas</div>
                        <div class="cert-school-phone">(043) 404-9927</div>
                        <div class="cert-school-motto">“And Jesus grew in wisdom and stature, and in favor with God and men.” &nbsp;&nbsp;&nbsp; Luke 2:52</div>
                    </div>
                </div>
            </div>

            {{-- ── 2. Certificate of Good Moral ── --}}
            @if($docKind === 'good_moral')
                <hr class="cert-good-moral-hr">

                <div class="cert-good-moral-doc">
                    <h2 class="cert-good-moral-title">CERTIFICATE OF GOOD MORAL</h2>

                    <div class="cert-good-moral-salutation">TO WHOM IT MAY CONCERN:</div>

                    <p class="cert-good-moral-para">
                        THIS IS TO CERTIFY that <span class="cert-fill cert-fill-name">{{ $fullName ?: '_______________________________________' }}</span> was officially enrolled as Grade <span class="cert-fill cert-fill-grade">{{ $gradeClean }}</span> student of Christ Centered Academy of Lipa City Inc., <span class="nowrap">Purok 1,</span> Inosluban, Lipa City, Batangas, during the school year <span class="cert-fill cert-fill-sy">{{ $syDisplay }}</span>.
                    </p>

                    <p class="cert-good-moral-para">
                        This is to certify further that the aforementioned student has no derogatory record on file and has not violated any of our school rules and regulations.
                    </p>

                    <p class="cert-good-moral-para">
                        This certification is issued upon his/her request for {{ $purposePhrase }}.
                    </p>

                    <p class="cert-good-moral-para cert-good-moral-para-date">
                        Given this <span class="cert-fill cert-fill-date">{{ $dateGivenText }}</span> <span class="nowrap">at Christ Centered Academy of Lipa City Inc.</span>
                    </p>

                    <div class="cert-good-moral-sig-wrap">
                        <div class="cert-good-moral-sig-name">MA. VENUS P. ALEJANDRO, MCE DEL (h.c.)</div>
                        <div class="cert-good-moral-sig-title">School Head</div>
                    </div>

                    <div class="cert-good-moral-note">
                        Note: Not valid without seal.
                    </div>
                </div>

            {{-- ── 3. Certificate of Enrollment ── --}}
            @elseif($docKind === 'enrollment')

                <div class="cert-enrollment-doc">
                    <h2 class="cert-enrollment-title">CERTIFICATE OF ENROLLMENT</h2>

                    <div class="cert-enrollment-salutation">To Whom It May Concern:</div>

                    <p class="cert-enrollment-para cert-enrollment-para-indent">
                        This is to certify that <span class="cert-fill cert-fill-name">{{ $fullName ?: '_______________________________________' }}</span> is currently enrolled as Grade <span class="cert-fill cert-fill-grade">{{ $gradeClean }}</span> pupil in this school for School Year <span class="cert-fill cert-fill-sy">{{ $syDisplay }}</span>.
                    </p>

                    <p class="cert-enrollment-para">
                        This certification is issued upon the request of his/her {{ $guardianRelation }}, <span class="cert-fill cert-fill-guardian">{{ $guardianName ?: '__________________________________' }}</span>, for all legal intents and purposes which serve his/her best.
                    </p>

                    <p class="cert-enrollment-para">
                        Issued this <span class="cert-fill cert-fill-date">{{ $dateGivenText }}</span> at CCALCI, Purok 1, Brgy. Inosluban, Lipa City.
                    </p>

                    <div class="cert-enrollment-signatures">
                        <div style="margin-bottom: 35px;">
                            <div class="cert-sig-lead">Signed by:</div>
                            <div class="cert-sig-name-underline">MA. CRIZEL V. TONDO</div>
                            <div class="cert-sig-role">School Registrar</div>
                        </div>

                        <div class="cert-enrollment-bottom-row">
                            <div>
                                <div class="cert-sig-lead" style="margin-bottom: 25px;">Noted by:</div>
                                <div class="cert-sig-name-underline">MA. VENUS P. ALEJANDRO</div>
                                <div class="cert-sig-role">School Head</div>
                            </div>

                            <div class="cert-enrollment-note">
                                Note: Not valid without seal.
                            </div>
                        </div>
                    </div>
                </div>

            @else

                <div class="cca-generic-doc">
                    <h2 class="cca-generic-title">{{ $docHeading }}</h2>

                    <div style="font-size: 1.05rem; font-weight: 700; margin-bottom: 22px;">TO WHOM IT MAY CONCERN:</div>

                    <p style="font-size: 1.05rem; line-height: 1.9; margin-bottom: 18px; text-align: justify; text-indent: 40px;">
                        This is to certify that <span class="cert-fill cert-fill-name">{{ $fullName ?: '_______________________________________' }}</span>
                        @if($student?->student_number)
                            (Student No. <strong>{{ $student->student_number }}</strong>)
                        @endif
                        is a bona fide learner of <strong>Christ Centered Academy of Lipa City Inc.</strong>
                        ({{ $student?->grade_level ?? 'Enrolled Pupil' }}, School Year <strong>{{ $syDisplay }}</strong>).
                    </p>

                    <p style="font-size: 1.05rem; line-height: 1.9; margin-bottom: 18px; text-align: justify; text-indent: 40px;">
                        This official certification is issued upon his/her request for <strong>{{ $documentRequest->purpose ?: 'official purpose' }}</strong>.
                    </p>

                    <p style="font-size: 1.05rem; line-height: 1.9; margin-bottom: 18px; text-align: justify; text-indent: 40px;">
                        Given this <span class="cert-fill cert-fill-date">{{ $dateGivenText }}</span> at Christ Centered Academy of Lipa City Inc., Lipa City, Batangas, Philippines.
                    </p>

                    <div class="cca-generic-signatories">
                        <div>
                            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 30px; text-transform: uppercase;">Signed by:</div>
                            <div class="cca-generic-sign-line">MA. CRIZEL V. TONDO</div>
                            <div style="font-size: 0.82rem; color: #64748b; margin-top: 2px;">School Registrar</div>
                        </div>
                        <div>
                            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 30px; text-transform: uppercase;">Noted by:</div>
                            <div class="cca-generic-sign-line">MA. VENUS P. ALEJANDRO, MCE DEL (h.c.)</div>
                            <div style="font-size: 0.82rem; color: #64748b; margin-top: 2px;">School Head</div>
                        </div>
                    </div>

                    <div style="margin-top: auto; padding-top: 30px; font-size: 0.88rem;">
                        Note: Not valid without seal.
                    </div>
                </div>

            @endif

        </div>
    @endif
</div>
@endsection

@push('scripts')
<script @nonce>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('printCertificateBtn');
    if (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    }
});
</script>
@endpush
