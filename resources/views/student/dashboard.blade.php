@extends('layouts.dashboard')

@section('title', 'Student Dashboard')
@section('page_title', 'Student Portal')

@section('content')
<style>
    /* Lively Student Portal Hero Banner */
    .portal-hero-banner {
        background: linear-gradient(135deg, #07095a 0%, #0d226b 45%, #143a91 80%, #1e3a8a 100%);
        border-radius: 20px;
        padding: 28px 32px;
        position: relative;
        overflow: hidden;
        color: #ffffff;
        margin-bottom: 24px;
        box-shadow: 0 10px 30px -5px rgba(7, 9, 90, 0.35);
        border: 1px solid rgba(255, 222, 27, 0.25);
    }

    /* Ambient Decorative Glows in CCA Website Colors */
    .portal-hero-banner::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -40px;
        width: 240px;
        height: 240px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.22) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .portal-hero-banner::after {
        content: '';
        position: absolute;
        bottom: -70px;
        left: 25%;
        width: 260px;
        height: 260px;
        background: radial-gradient(circle, rgba(207, 7, 7, 0.18) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .portal-hero-content {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 28px;
    }

    /* Student Avatar with Gold CCA Ring */
    .student-avatar-ring {
        width: 108px;
        height: 108px;
        border-radius: 50%;
        border: 4px solid #ffde1b;
        box-shadow: 0 0 0 4px rgba(255, 222, 27, 0.3), 0 8px 24px rgba(0, 0, 0, 0.35);
        overflow: hidden;
        flex: 0 0 auto;
        background: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s ease;
    }

    .student-avatar-ring:hover {
        transform: scale(1.05) rotate(2deg);
    }

    .student-avatar-ring img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .student-avatar-initials {
        font-size: 2.2rem;
        font-weight: 900;
        color: #ffde1b;
        font-family: var(--font-heading);
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
    }

    .student-hero-info {
        flex: 1;
        min-width: 0;
    }

    .student-hero-top-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .badge-id {
        background: rgba(255, 222, 27, 0.18);
        color: #ffde1b;
        border: 1px solid rgba(255, 222, 27, 0.45);
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge-lrn {
        background: rgba(207, 7, 7, 0.22);
        color: #fecaca;
        border: 1px solid rgba(207, 7, 7, 0.5);
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .student-hero-name {
        margin: 0 0 12px;
        color: #ffffff;
        font-size: 1.75rem;
        font-family: var(--font-heading);
        font-weight: 900;
        letter-spacing: -0.02em;
        line-height: 1.2;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    }

    .student-hero-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
        gap: 10px 14px;
        margin-bottom: 14px;
    }

    .meta-pill {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(8px);
        padding: 8px 12px;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
    }

    .meta-pill-label {
        font-size: 0.62rem;
        text-transform: uppercase;
        font-weight: 800;
        letter-spacing: 0.06em;
        color: #ffde1b;
        margin-bottom: 2px;
    }

    .meta-pill-val {
        font-size: 0.85rem;
        font-weight: 700;
        color: #ffffff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .student-status-badge {
        background: #ffde1b;
        color: #07095a;
        padding: 5px 16px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 14px rgba(255, 222, 27, 0.4);
    }

    .student-status-badge::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #cf0707;
        display: inline-block;
        box-shadow: 0 0 6px #cf0707;
    }

    /* Vibrant Service Section */
    .portal-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 28px 0 16px;
    }

    .portal-section-title {
        font-size: 1.05rem;
        font-weight: 900;
        font-family: var(--font-heading);
        color: #07095a;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }

    .portal-section-title i {
        color: #cf0707;
        width: 22px;
        height: 22px;
    }

    .portal-services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
    }

    /* Card Item */
    .cca-service-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 20px;
        text-decoration: none;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        position: relative;
        overflow: hidden;
        transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
    }

    .cca-service-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--card-accent, #07095a);
        transition: height 0.25s ease;
    }

    .cca-service-card:hover {
        transform: translateY(-5px);
        border-color: var(--card-accent, #07095a);
        box-shadow: 0 14px 28px -4px rgba(7, 9, 90, 0.12), 0 6px 14px -2px rgba(255, 222, 27, 0.1);
    }

    .cca-service-card:hover::before {
        height: 6px;
    }

    .service-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        margin-bottom: 14px;
    }

    .service-card-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--icon-bg, #f1f5f9);
        color: var(--icon-color, #07095a);
        box-shadow: 0 4px 12px var(--icon-shadow, rgba(7, 9, 90, 0.08));
        transition: transform 0.25s ease;
    }

    .cca-service-card:hover .service-card-icon {
        transform: scale(1.1) rotate(4deg);
    }

    .service-card-tag {
        font-size: 0.65rem;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 10px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        background: var(--tag-bg, rgba(7, 9, 90, 0.06));
        color: var(--tag-color, #07095a);
    }

    .service-card-title {
        font-size: 1.02rem;
        font-weight: 800;
        font-family: var(--font-heading);
        color: #07095a;
        margin: 0 0 6px;
        line-height: 1.25;
    }

    .service-card-desc {
        font-size: 0.78rem;
        color: #64748b;
        margin: 0 0 16px;
        line-height: 1.4;
        flex: 1;
    }

    .service-card-footer {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        font-size: 0.75rem;
        font-weight: 800;
        color: var(--card-accent, #07095a);
    }

    .service-card-footer i {
        width: 15px;
        height: 15px;
        transition: transform 0.2s ease;
    }

    .cca-service-card:hover .service-card-footer i {
        transform: translateX(4px);
    }

    /* Specific Card Color Schemes strictly using Blue, Yellow, Red */
    .card-grades {
        --card-accent: #07095a;
        --icon-bg: #07095a;
        --icon-color: #ffde1b;
        --icon-shadow: rgba(7, 9, 90, 0.25);
        --tag-bg: rgba(255, 222, 27, 0.2);
        --tag-color: #07095a;
    }

    .card-schedule {
        --card-accent: #cf0707;
        --icon-bg: #cf0707;
        --icon-color: #ffffff;
        --icon-shadow: rgba(207, 7, 7, 0.25);
        --tag-bg: rgba(207, 7, 7, 0.1);
        --tag-color: #cf0707;
    }

    .card-assignments {
        --card-accent: #143a91;
        --icon-bg: #143a91;
        --icon-color: #ffde1b;
        --icon-shadow: rgba(20, 58, 145, 0.25);
        --tag-bg: rgba(20, 58, 145, 0.1);
        --tag-color: #143a91;
    }

    .card-payments {
        --card-accent: #b45309;
        --icon-bg: #ffde1b;
        --icon-color: #07095a;
        --icon-shadow: rgba(255, 222, 27, 0.35);
        --tag-bg: rgba(255, 222, 27, 0.25);
        --tag-color: #92400e;
    }

    .card-documents {
        --card-accent: #cf0707;
        --icon-bg: #fee2e2;
        --icon-color: #cf0707;
        --icon-shadow: rgba(207, 7, 7, 0.15);
        --tag-bg: rgba(207, 7, 7, 0.12);
        --tag-color: #cf0707;
    }

    .card-announcements {
        --card-accent: #07095a;
        --icon-bg: #e0e7ff;
        --icon-color: #07095a;
        --icon-shadow: rgba(7, 9, 90, 0.15);
        --tag-bg: rgba(7, 9, 90, 0.1);
        --tag-color: #07095a;
    }

    .card-settings {
        --card-accent: #07095a;
        --icon-bg: #07095a;
        --icon-color: #ffde1b;
        --icon-shadow: rgba(7, 9, 90, 0.25);
        --tag-bg: rgba(7, 9, 90, 0.1);
        --tag-color: #07095a;
    }

    /* Outstanding Balance Notice */
    .cca-balance-alert {
        background: linear-gradient(135deg, #cf0707 0%, #991b1b 100%);
        border-radius: 16px;
        padding: 16px 20px;
        color: #ffffff;
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
        box-shadow: 0 8px 20px rgba(207, 7, 7, 0.25);
        border: 1px solid rgba(255, 222, 27, 0.4);
    }

    .cca-balance-alert i {
        color: #ffde1b;
        flex-shrink: 0;
    }

    @media (max-width: 1023px) {
        .portal-services-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 14px !important;
        }

        .student-hero-meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
        }
    }

    @media (max-width: 768px) {
        .portal-hero-banner {
            padding: 22px 20px !important;
        }

        .portal-hero-content {
            flex-direction: column !important;
            text-align: center !important;
            gap: 16px !important;
        }

        .student-hero-info {
            width: 100% !important;
            min-width: 0 !important;
        }

        .student-hero-top-badges {
            justify-content: center !important;
        }

        .student-hero-name {
            font-size: clamp(1.3rem, 4vw, 1.55rem) !important;
        }

        .student-hero-meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            text-align: left !important;
        }
    }

    @media (max-width: 599px) {
        .portal-hero-banner {
            padding: 16px !important;
            border-radius: 18px !important;
        }

        .student-avatar-ring {
            width: 74px !important;
            height: 74px !important;
            border-width: 3px !important;
        }

        .student-hero-name {
            font-size: 1.25rem !important;
        }

        .portal-services-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 10px !important;
        }

        .cca-service-card {
            min-height: 116px !important;
            padding: 12px !important;
            border-radius: 14px !important;
        }

        .service-card-desc {
            display: none !important;
        }

        .service-card-title {
            font-size: 0.92rem !important;
        }

        .service-card-icon {
            width: 40px !important;
            height: 40px !important;
            border-radius: 10px !important;
            margin-bottom: 6px !important;
        }

        .service-card-bottom {
            margin-top: auto !important;
            padding-top: 6px !important;
        }
    }

    @media (max-width: 420px) {
        .portal-hero-banner {
            padding: 14px 12px !important;
            border-radius: 14px !important;
        }

        .student-avatar-ring {
            width: 68px !important;
            height: 68px !important;
        }

        .student-avatar-initials {
            font-size: 1.45rem !important;
        }

        .student-hero-name {
            font-size: 1.18rem !important;
            margin-bottom: 6px !important;
        }

        .badge-id,
        .badge-lrn {
            font-size: 0.65rem !important;
            padding: 2px 7px !important;
        }

        .student-hero-meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 6px !important;
        }

        .meta-pill {
            padding: 5px 7px !important;
        }

        .meta-pill-label {
            font-size: 0.56rem !important;
        }

        .meta-pill-val {
            font-size: 0.74rem !important;
        }

        .student-status-badge {
            font-size: 0.68rem !important;
            padding: 4px 10px !important;
        }
    }
</style>

<div class="dashboard-toolbar">
    <div>
        <h3 style="color:#07095a; font-family:var(--font-heading); font-weight:900;">Welcome, {{ Auth::user()->name }}! 👋</h3>
        <p style="color:#64748b; font-weight:500;">Access your academic records, schedules, and student services.</p>
    </div>
    <div style="font-size:0.8rem; color:#07095a; font-weight:800; background:#ffffff; padding:6px 14px; border-radius:20px; border:1px solid #e2e8f0; box-shadow:0 2px 6px rgba(7,9,90,0.04);">
        <i data-lucide="calendar" style="width:14px; height:14px; color:#cf0707; vertical-align:middle; margin-right:4px;"></i>
        {{ now()->format('l, F j, Y') }}
    </div>
</div>

<!-- Lively Student Portal Hero Banner -->
<div class="portal-hero-banner">
    <div class="portal-hero-content">
        <div class="student-avatar-ring">
            @if($student && $student->avatar_url)
                <img src="{{ $student->avatar_url }}" alt="Profile Photo">
            @else
                <span class="student-avatar-initials">
                    {{ $student?->initials ?? 'ST' }}
                </span>
            @endif
        </div>
        <div class="student-hero-info">
            <div class="student-hero-top-badges">
                @if($student?->student_number)
                    <span class="badge-id">
                        <i data-lucide="hash" style="width:12px;height:12px;"></i> ID: {{ $student->student_number }}
                    </span>
                @endif
                @if($student?->lrn)
                    <span class="badge-lrn">
                        <i data-lucide="fingerprint" style="width:12px;height:12px;"></i> LRN: {{ $student->lrn }}
                    </span>
                @endif
            </div>

            <h2 class="student-hero-name">{{ Auth::user()->name }}</h2>

            <div class="student-hero-meta-grid">
                @if($student?->grade_level)
                    <div class="meta-pill">
                        <span class="meta-pill-label">Grade Level</span>
                        <span class="meta-pill-val">{{ $student->grade_level }}</span>
                    </div>
                @endif

                @if($student?->schoolYear)
                    <div class="meta-pill">
                        <span class="meta-pill-label">Academic Year</span>
                        <span class="meta-pill-val">S.Y. {{ $student->schoolYear->name }}</span>
                    </div>
                @endif

                @if($student?->gender)
                    <div class="meta-pill">
                        <span class="meta-pill-label">Gender</span>
                        <span class="meta-pill-val">{{ ucfirst($student->gender) }}</span>
                    </div>
                @endif

                @if($student?->guardian_name)
                    <div class="meta-pill">
                        <span class="meta-pill-label">Guardian</span>
                        <span class="meta-pill-val">{{ $student->guardian_name }}</span>
                    </div>
                @endif

                @if($student?->guardian_phone)
                    <div class="meta-pill">
                        <span class="meta-pill-label">Guardian Contact</span>
                        <span class="meta-pill-val">{{ $student->guardian_phone }}</span>
                    </div>
                @endif
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-top: 14px;">
                <span class="student-status-badge">
                    {{ strtoupper($student?->enrollment_status ?? 'ENROLLED') }}
                </span>
            </div>
        </div>
    </div>
</div>



<!-- Academic Services Section -->
<div class="portal-section-header">
    <h4 class="portal-section-title">
        <i data-lucide="graduation-cap"></i>
        Academic Services
    </h4>
</div>
<div class="portal-services-grid">
    <a href="{{ route('student.id-card') }}" class="cca-service-card" style="--card-accent: #07095a; --icon-bg: #07095a; --icon-color: #ffde1b; --icon-shadow: rgba(7, 9, 90, 0.25); --tag-bg: rgba(255, 222, 27, 0.2); --tag-color: #07095a;">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="credit-card" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Official ID</span>
        </div>
        <div class="service-card-title">School ID Card</div>
        <div class="service-card-desc">View and print your official CCA Student ID card (DepEd CR80 standard).</div>
        <div class="service-card-footer">
            <span>View & Print ID</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>

    <a href="{{ route('student.grades.index') }}" class="cca-service-card card-grades">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="award" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Official SF-9</span>
        </div>
        <div class="service-card-title">My Grades</div>
        <div class="service-card-desc">Check quarterly academic performance, grading sheets, and report cards.</div>
        <div class="service-card-footer">
            <span>View Report Card</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>

    <a href="{{ route('student.schedule.index') }}" class="cca-service-card card-schedule">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="calendar-days" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Class Timetable</span>
        </div>
        <div class="service-card-title">My Schedule</div>
        <div class="service-card-desc">Review your weekly schedule, class times, room numbers, and subject teachers.</div>
        <div class="service-card-footer">
            <span>View Schedule</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>

    <a href="{{ route('student.assignments.index') }}" class="cca-service-card card-assignments">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="clipboard-list" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Classroom Tasks</span>
        </div>
        <div class="service-card-title">Assignments</div>
        <div class="service-card-desc">Access classroom coursework, pending quizzes, submission portals, and study guides.</div>
        <div class="service-card-footer">
            <span>Open Tasks</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>
</div>

<!-- Student Records & Support Section -->
<div class="portal-section-header">
    <h4 class="portal-section-title">
        <i data-lucide="file-text"></i>
        Student Services
    </h4>
</div>
<div class="portal-services-grid">
    <a href="{{ route('student.documents.index') }}" class="cca-service-card card-documents">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="file-text" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Registrar</span>
        </div>
        <div class="service-card-title">Document Requests</div>
        <div class="service-card-desc">Request Certificates of Enrollment, Good Moral certificates, and certified true copies.</div>
        <div class="service-card-footer">
            <span>Request Docs</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>

    <a href="{{ route('student.announcements.index') }}" class="cca-service-card card-announcements">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="megaphone" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Campus News</span>
        </div>
        <div class="service-card-title">Announcements</div>
        <div class="service-card-desc">Stay informed with official school news, holiday schedules, and event bulletins.</div>
        <div class="service-card-footer">
            <span>Read Updates</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>

    <a href="{{ route('student.settings.index') }}" class="cca-service-card card-settings">
        <div class="service-card-top">
            <div class="service-card-icon"><i data-lucide="shield-check" style="width:24px;height:24px;"></i></div>
            <span class="service-card-tag">Security</span>
        </div>
        <div class="service-card-title">Account Settings</div>
        <div class="service-card-desc">Manage your account profile, login credentials, and password preferences.</div>
        <div class="service-card-footer">
            <span>Manage Account</span>
            <i data-lucide="arrow-right"></i>
        </div>
    </a>
</div>
@endsection
