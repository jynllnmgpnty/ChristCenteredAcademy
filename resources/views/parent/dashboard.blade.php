@extends('layouts.dashboard')

@section('title', 'Parent Portal Dashboard')
@section('page_title', 'Parent Portal')

@section('content')
<style>
    /* ============================================================
       CCA PARENT PORTAL — MODERNIZED DASHBOARD
       Strict Tri-Color Palette: Navy (#07095a), Gold (#ffde1b), Red (#cf0707)
       ============================================================ */
    .parent-dashboard-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* ─── Hero Banner (Synchronized with Student Portal) ─── */
    .parent-hero-banner {
        background: linear-gradient(135deg, #07095a 0%, #143a91 60%, #030443 100%);
        border-radius: 20px;
        padding: clamp(20px, 3vw, 28px);
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.15);
        display: flex;
        align-items: center;
        gap: 22px;
        flex-wrap: wrap;
    }
    .parent-hero-banner::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.25) 0%, transparent 70%);
        pointer-events: none;
    }
    .parent-hero-banner::after {
        content: '';
        position: absolute;
        bottom: -50px;
        right: 80px;
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(207, 7, 7, 0.2) 0%, transparent 70%);
        pointer-events: none;
    }

    .parent-hero-avatar-wrap {
        width: 76px;
        height: 76px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.12);
        border: 2px solid #ffde1b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', sans-serif;
        font-size: 1.6rem;
        font-weight: 900;
        color: #ffde1b;
        flex-shrink: 0;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }
    .parent-hero-avatar-wrap img {
        width: 100%;
        height: 100%;
        border-radius: 18px;
        object-fit: cover;
        display: block;
    }

    .parent-hero-info {
        flex: 1;
        min-width: 260px;
        z-index: 2;
    }
    .parent-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 3px 12px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #ffde1b;
        margin-bottom: 6px;
    }
    .parent-hero-name {
        margin: 0 0 8px 0;
        font-family: 'Outfit', sans-serif;
        font-size: clamp(1.4rem, 2.5vw, 1.85rem);
        font-weight: 900;
        letter-spacing: -0.01em;
        line-height: 1.2;
        color: #ffffff;
    }

    .parent-hero-meta-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
    }
    .parent-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.18);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.78rem;
    }
    .parent-meta-pill-label {
        color: rgba(255, 255, 255, 0.7);
        font-weight: 600;
    }
    .parent-meta-pill-val {
        color: #ffffff;
        font-weight: 800;
    }

    /* ─── Child Selector Bar ─── */
    .child-selector-strip {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        padding: 14px 20px;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .child-selector-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.82rem;
        font-weight: 800;
        color: #07095a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .child-pills-list {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
    }
    .child-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        border: 1.5px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        transition: all 0.2s ease;
    }
    .child-pill-btn:hover {
        border-color: #07095a;
        color: #07095a;
        background: #eff6ff;
        transform: translateY(-1px);
    }
    .child-pill-btn.active-child {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }
    .child-pill-btn.active-child i {
        color: #ffde1b !important;
    }

    /* ─── Urgent Balance Alert (Student Portal Pattern) ─── */
    .cca-balance-alert {
        background: linear-gradient(135deg, #cf0707 0%, #991b1b 100%);
        border-radius: 16px;
        padding: 16px 20px;
        color: #ffffff;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 6px 20px rgba(207, 7, 7, 0.2);
        flex-wrap: wrap;
    }

    /* ─── Portal Services Grid (Direct Parity with Student Portal) ─── */
    .portal-services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 14px;
    }
    @media (max-width: 1200px) {
        .portal-services-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
    }
    @media (max-width: 768px) {
        .parent-hero-banner {
            padding: 20px 18px !important;
            gap: 16px !important;
        }
        .parent-hero-avatar-wrap {
            width: 70px !important;
            height: 70px !important;
            font-size: 1.5rem !important;
        }
        .parent-hero-info {
            min-width: 0 !important;
            width: 100% !important;
        }
        .portal-services-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 12px; }
    }
    @media (max-width: 599px) {
        .parent-hero-banner {
            flex-direction: column !important;
            align-items: center !important;
            text-align: center !important;
            padding: 18px 14px !important;
            border-radius: 18px !important;
        }
        .parent-hero-avatar-wrap {
            width: 68px !important;
            height: 68px !important;
            font-size: 1.45rem !important;
            border-radius: 16px !important;
        }
        .parent-hero-name {
            font-size: 1.25rem !important;
            margin-bottom: 6px !important;
        }
        .parent-hero-badge {
            margin: 0 auto 6px auto !important;
        }
        .parent-hero-meta-grid {
            justify-content: center !important;
            gap: 6px !important;
        }
        .parent-meta-pill {
            font-size: 0.72rem !important;
            padding: 3px 10px !important;
        }
        .portal-services-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 10px; }
        .cca-service-card { padding: 12px !important; min-height: 116px !important; border-radius: 14px; }
        .service-card-desc { display: none !important; }
        .service-card-title { font-size: 0.9rem !important; }
        .service-card-icon { width: 38px !important; height: 38px !important; margin-bottom: 6px !important; }
    }
    @media (max-width: 420px) {
        .parent-hero-banner {
            padding: 14px 12px !important;
            border-radius: 14px !important;
        }
        .parent-hero-avatar-wrap {
            width: 60px !important;
            height: 60px !important;
            font-size: 1.35rem !important;
        }
        .parent-hero-name {
            font-size: 1.18rem !important;
        }
    }

    .cca-service-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        padding: 16px 14px;
        display: flex;
        flex-direction: column;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        position: relative;
        overflow: hidden;
    }
    .cca-service-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: #07095a;
        transition: height 0.2s ease;
    }
    .cca-service-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.1);
        border-color: rgba(7, 9, 90, 0.2);
    }
    .cca-service-card:hover::before {
        height: 5px;
    }
    .card-grades::before { background: #07095a; }
    .card-payments::before { background: #ffde1b; }
    .card-docs::before { background: #143a91; }
    .card-messages::before { background: #cf0707; }
    .card-announcements::before { background: #07095a; }
    .card-feedback::before { background: #d97706; }
    .card-security::before { background: #07095a; }

    .service-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }
    .icon-navy { background: #eff6ff; color: #07095a; }
    .icon-gold { background: #fffbeb; color: #b45309; }
    .icon-blue { background: #dbeafe; color: #143a91; }
    .icon-red { background: #fef2f2; color: #cf0707; }

    .service-card-title {
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        font-weight: 800;
        color: #07095a;
        margin: 0 0 4px 0;
    }
    .service-card-desc {
        font-size: 0.74rem;
        color: #64748b;
        line-height: 1.4;
        margin-bottom: 10px;
        flex: 1;
    }
    .service-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.74rem;
        font-weight: 800;
        color: #07095a;
        border-top: 1px solid #f1f5f9;
        padding-top: 8px;
    }

    /* ─── Two-Column Primary Workspace ─── */
    .workspace-two-col {
        display: grid;
        grid-template-columns: minmax(0, 5fr) minmax(0, 6fr);
        gap: 20px;
    }
    @media (max-width: 992px) {
        .workspace-two-col { grid-template-columns: 1fr; }
    }

    .modern-panel-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1.5px solid #e2e8f0;
        padding: 22px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 16px;
    }
    .modern-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        border-bottom: 1.5px solid #f1f5f9;
        padding-bottom: 12px;
    }
    .modern-panel-header h4 {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.05rem;
        font-weight: 900;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Grades Visualization */
    .grade-overview-flex {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }
    .quarter-boxes-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        flex: 1;
        min-width: 200px;
    }
    .quarter-stat-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 6px;
        text-align: center;
    }
    .quarter-stat-box span {
        display: block;
        font-size: 0.68rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .quarter-stat-box strong {
        font-size: 1.05rem;
        font-weight: 900;
        color: #07095a;
    }

    /* Three-Column Bottom Grid */
    .workspace-three-col {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }
    @media (max-width: 992px) {
        .workspace-three-col { grid-template-columns: 1fr; }
    }

    /* Date Badges */
    .event-item-box {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .event-item-box:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .calendar-badge {
        width: 46px;
        height: 50px;
        border-radius: 10px;
        border: 1.5px solid #07095a;
        text-align: center;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        flex-shrink: 0;
    }
    .calendar-badge .month {
        background: #07095a;
        color: #ffde1b;
        font-size: 0.62rem;
        font-weight: 900;
        padding: 2px 0;
        text-transform: uppercase;
    }
    .calendar-badge .day {
        font-family: 'Outfit', sans-serif;
        font-size: 1.15rem;
        font-weight: 900;
        color: #07095a;
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
    }
</style>

<div class="parent-dashboard-container">

    {{-- =========================================================
       1. HERO WELCOME BANNER (Synchronized with Student Portal)
       ========================================================= --}}
    <div class="parent-hero-banner">
        <div class="parent-hero-avatar-wrap">
            @if($parent?->avatar_url)
                <img src="{{ $parent->avatar_url }}" alt="{{ $parent->name ?? 'Parent' }}">
            @else
                {{ strtoupper(substr($parent->first_name ?? $parent->name ?? 'P', 0, 1) . (explode(' ', $parent->last_name ?? '')[0][0] ?? '')) }}
            @endif
        </div>

        <div class="parent-hero-info">
            <div class="parent-hero-badge">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: #ffde1b;"></span>
                <span>CCA Parent Portal Access</span>
            </div>

            <h2 class="parent-hero-name">
                Welcome, {{ $parent->first_name ?? $parent->name ?? 'Parent' }}!
            </h2>

            <div class="parent-hero-meta-grid">
                <div class="parent-meta-pill">
                    <span class="parent-meta-pill-label">Linked Children:</span>
                    <span class="parent-meta-pill-val">{{ $students->count() }} Student{{ $students->count() > 1 ? 's' : '' }}</span>
                </div>

                @if($student)
                    <div class="parent-meta-pill">
                        <span class="parent-meta-pill-label">Payment Plan:</span>
                        <span class="parent-meta-pill-val" style="display: inline-flex; align-items: center; gap: 4px;">
                            <i data-lucide="{{ $student->payment_scheme === 'full_payment' ? 'zap' : 'calendar' }}" style="width: 12px; height: 12px; color: #ffde1b;"></i>
                            {{ str_replace(' (10 Monthly Terms)', '', $student->payment_scheme_label) }}
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- =========================================================
       2. LINKED STUDENTS SELECTOR STRIP
       ========================================================= --}}
    @if($students->isNotEmpty())
        <div class="child-selector-strip">
            <div class="child-selector-title">
                <i data-lucide="users" style="width: 16px; height: 16px; color: #07095a;"></i>
                <span>Select Child to Monitor:</span>
            </div>

            <div class="child-pills-list">
                @foreach($students as $item)
                    <a href="?student_id={{ $item->id }}" 
                       class="child-pill-btn {{ ($student && $student->id === $item->id) ? 'active-child' : '' }}">
                        <i data-lucide="user" style="width: 13px; height: 13px; color: #143a91;"></i>
                        <span>{{ $item->full_name }}</span>
                        <span style="font-size: 0.68rem; opacity: 0.85; padding-left: 4px; border-left: 1px solid currentColor;">
                            {{ $item->grade_level }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- =========================================================
       3. OUTSTANDING BALANCE ALERT (If active balance exists)
       ========================================================= --}}
    @if($outstandingBalance > 0)
        <div class="cca-balance-alert">
            <i data-lucide="alert-triangle" style="width: 28px; height: 28px; color: #ffde1b; flex-shrink: 0;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.92rem; text-transform: uppercase; letter-spacing: 0.04em; color: #ffde1b; display: block; margin-bottom: 2px;">
                    Account Statement Notice
                </strong>
                <span style="font-size: 0.86rem; line-height: 1.4;">
                    Your account for <strong>{{ $student?->full_name }}</strong> has an outstanding balance of <strong>₱ {{ number_format($outstandingBalance, 2) }}</strong>. Please settle your dues with the CCA Finance Office.
                </span>
            </div>
            <a href="{{ route('parent.payments.index', ['student_id' => $student?->id]) }}" style="background: #ffde1b; color: #07095a; padding: 7px 18px; border-radius: 20px; font-size: 0.78rem; font-weight: 900; text-decoration: none; text-transform: uppercase; white-space: nowrap; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                View Statement &rarr;
            </a>
        </div>
    @endif

    {{-- =========================================================
       4. QUICK SERVICES & NAVIGATION GRID (Direct Student Portal Parity)
       ========================================================= --}}
    <div class="portal-services-grid">
        {{-- Card 1: Grades & Report Card --}}
        <a href="{{ route('parent.grades.index', ['student_id' => $student?->id]) }}" class="cca-service-card card-grades">
            <div class="service-card-icon icon-navy">
                <i data-lucide="award" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Academic Grades</div>
            <div class="service-card-desc">Official SF9 progress report cards, quarterly marks & general average.</div>
            <div class="service-card-footer">
                <span>View SF9 Card</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 2: Tuition & Billing --}}
        <a href="{{ route('parent.payments.index', ['student_id' => $student?->id]) }}" class="cca-service-card card-payments">
            <div class="service-card-icon icon-gold">
                <i data-lucide="credit-card" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Tuition &amp; Billing</div>
            <div class="service-card-desc">Track payment ledger, official receipts, and installment breakdown.</div>
            <div class="service-card-footer">
                <span>View Billing</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 3: Document Requests --}}
        <a href="{{ route('parent.documents.index', ['student_id' => $student?->id]) }}" class="cca-service-card card-docs">
            <div class="service-card-icon icon-blue">
                <i data-lucide="file-text" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Document Requests</div>
            <div class="service-card-desc">Request certified copies of Form 138, Good Moral, & certificates.</div>
            <div class="service-card-footer">
                <span>Request Docs</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 4: Direct Teacher Messages --}}
        <a href="{{ route('parent.messages.index') }}" class="cca-service-card card-messages">
            <div class="service-card-icon icon-red">
                <i data-lucide="message-square" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Teacher Messages</div>
            <div class="service-card-desc">Direct communications with class advisers and subject instructors.</div>
            <div class="service-card-footer">
                <span>Open Chat</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 5: Announcements --}}
        <a href="{{ route('parent.announcements.index') }}" class="cca-service-card card-announcements">
            <div class="service-card-icon icon-navy">
                <i data-lucide="megaphone" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Announcements</div>
            <div class="service-card-desc">Stay informed with school advisories, holiday memos, and event schedules.</div>
            <div class="service-card-footer">
                <span>Read Bulletins</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 6: Feedback & Suggestions --}}
        <a href="{{ route('parent.feedback.index') }}" class="cca-service-card card-feedback">
            <div class="service-card-icon icon-gold">
                <i data-lucide="thumbs-up" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Feedback &amp; Support</div>
            <div class="service-card-desc">Submit suggestions, compliments, or concerns directly to administration.</div>
            <div class="service-card-footer">
                <span>Give Feedback</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>

        {{-- Card 7: Account Settings --}}
        <a href="{{ route('parent.settings.index') }}" class="cca-service-card card-security">
            <div class="service-card-icon icon-navy">
                <i data-lucide="shield-check" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="service-card-title">Account Settings</div>
            <div class="service-card-desc">Password management, login security &amp; account details.</div>
            <div class="service-card-footer">
                <span>Account Security</span>
                <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
            </div>
        </a>
    </div>

    {{-- =========================================================
       5. MAIN WORKSPACE PANELS (Row 1: Academic Records & Billing)
       ========================================================= --}}
    @if($student)
        <div class="workspace-two-col">
            {{-- Panel A: Academic Performance Overview --}}
            <div class="modern-panel-card">
                <div>
                    <div class="modern-panel-header">
                        <h4>
                            <i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: #07095a;"></i>
                            <span>{{ $student->first_name }}'s Academic Standing</span>
                        </h4>
                        <span style="font-size: 0.75rem; font-weight: 800; color: #143a91; background: #eff6ff; padding: 3px 10px; border-radius: 9999px;">
                            {{ $student->grade_level }}
                        </span>
                    </div>

                    @if($outstandingBalance > 0)
                        <div style="text-align: center; padding: 24px 16px; background: #fef2f2; border-radius: 12px; border: 1.5px dashed #fca5a5; margin: 14px 0;">
                            <div style="font-size: 2rem; margin-bottom: 6px;">🔒</div>
                            <strong style="color: #07095a; font-size: 0.95rem; font-weight: 800; display: block;">Official Marks Locked</strong>
                            <p style="font-size: 0.78rem; color: #64748b; line-height: 1.4; margin: 4px 0 12px 0;">
                                Access to quarterly marks is paused due to an outstanding balance.
                            </p>
                            <a href="{{ route('parent.payments.index', ['student_id' => $student->id]) }}" class="portal-action-btn btn-student" style="max-width: 220px; margin: 0 auto; padding: 6px 14px; font-size: 0.78rem;">
                                <i data-lucide="credit-card" style="width: 13px; height: 13px; color: #ffde1b;"></i> Settle &amp; Unlock
                            </a>
                        </div>
                    @else
                        <div class="grade-overview-flex" style="margin: 16px 0;">
                            {{-- Circular Average Indicator --}}
                            @php
                                $angle = ($generalAverage ?? 75) * 3.6;
                            @endphp
                            <div style="width: 96px; height: 96px; border-radius: 50%; background: conic-gradient(#07095a {{ $angle }}deg, #e2e8f0 0); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.08);">
                                <div style="width: 78px; height: 78px; border-radius: 50%; background: #ffffff; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                    <span style="font-family: 'Outfit', sans-serif; font-size: 1.4rem; font-weight: 900; color: #07095a; line-height: 1;">
                                        {{ $generalAverage ?? '—' }}
                                    </span>
                                    <span style="font-size: 0.58rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-top: 2px;">
                                        General Avg
                                    </span>
                                </div>
                            </div>

                            {{-- Terms Breakdown Grid (DepEd 3-Term System) --}}
                            <div class="quarter-boxes-grid">
                                @for($t = 1; $t <= 3; $t++)
                                    <div class="quarter-stat-box">
                                        <span>Term {{ $t }}</span>
                                        <strong>{{ $quarterGrades[$t] ?? '—' }}</strong>
                                    </div>
                                @endfor
                            </div>
                        </div>

                        <div style="background: #fffbeb; border-radius: 10px; border-left: 4px solid #ffde1b; padding: 10px 14px; font-size: 0.8rem; display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                            <div style="display: flex; align-items: center; gap: 6px; font-weight: 800; color: #07095a;">
                                <i data-lucide="star" style="width: 14px; height: 14px; color: #b45309; fill: #ffde1b;"></i>
                                <span>Academic Status:</span>
                            </div>
                            <span style="font-weight: 800; color: #b45309;">
                                {{ $generalAverage >= 90 ? 'Outstanding (90–100)' : ($generalAverage >= 85 ? 'Very Satisfactory (85–89)' : ($generalAverage >= 80 ? 'Satisfactory (80–84)' : ($generalAverage >= 75 ? 'Fairly Satisfactory (75–79)' : ($generalAverage !== null ? 'Did Not Meet Expectations (<75)' : 'No Grades Encoded')))) }}
                            </span>
                        </div>
                    @endif
                </div>

                <a href="{{ route('parent.grades.index', ['student_id' => $student->id]) }}" style="background: #07095a; color: #ffffff; padding: 9px 16px; border-radius: 9999px; text-decoration: none; font-size: 0.82rem; font-weight: 800; text-align: center; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 0.2s;">
                    <span>View Official SF9 Report Card</span>
                    <i data-lucide="arrow-right" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                </a>
            </div>

            {{-- Panel B: Tuition & Billing Breakdown --}}
            <div class="modern-panel-card">
                <div>
                    <div class="modern-panel-header">
                        <h4>
                            <i data-lucide="credit-card" style="width: 18px; height: 18px; color: #07095a;"></i>
                            <span>Billing &amp; Payment Ledger</span>
                        </h4>
                        @if($student->payment_scheme === 'full_payment')
                            <span style="background: #eef2ff; color: #3730a3; border: 1.5px solid #c7d2fe; font-size: 0.7rem; font-weight: 800; padding: 3px 10px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="zap" style="width: 11px; height: 11px; color: #4f46e5;"></i> {{ $student->payment_scheme_label }}
                            </span>
                        @else
                            <span style="background: #f0fdf4; color: #166534; border: 1.5px solid #bbf7d0; font-size: 0.7rem; font-weight: 800; padding: 3px 10px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="calendar" style="width: 11px; height: 11px; color: #16a34a;"></i> Installment
                            </span>
                        @endif
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 16px 0;">
                        {{-- Left Column: Fee Breakdown --}}
                        <div style="display: flex; flex-direction: column; gap: 6px; font-size: 0.82rem;">
                            <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 2px;">Account Summary</span>
                            <div style="display: flex; justify-content: space-between; color: #475569;">
                                <span>Total Assessed:</span>
                                <strong>₱ {{ number_format($totalFees, 2) }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; color: #16a34a;">
                                <span>Total Payments:</span>
                                <strong>- ₱ {{ number_format($totalPaid, 2) }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-top: 1.5px solid #e2e8f0; padding-top: 6px; color: {{ $outstandingBalance > 0 ? '#cf0707' : '#07095a' }}; font-weight: 800;">
                                <span>Balance:</span>
                                <span>₱ {{ number_format($outstandingBalance, 2) }}</span>
                            </div>
                        </div>

                        {{-- Right Column: Recent Payments snippet --}}
                        <div style="display: flex; flex-direction: column; gap: 6px; font-size: 0.78rem;">
                            <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 2px;">Recent Payments</span>
                            @forelse($payments as $pmt)
                                <div style="display: flex; justify-content: space-between; align-items: center; background: #f8fafc; padding: 5px 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                    <span>{{ $pmt->payment_date->format('M d') }} ({{ $pmt->or_number ?? 'OR' }})</span>
                                    <strong style="color: #07095a;">₱ {{ number_format($pmt->amount, 2) }}</strong>
                                </div>
                            @empty
                                <p style="color: #94a3b8; font-size: 0.75rem; margin: 0;">No payment history recorded.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <a href="{{ route('parent.payments.index', ['student_id' => $student->id]) }}" style="background: #f8fafc; border: 1.5px solid #07095a; color: #07095a; padding: 9px 16px; border-radius: 9999px; text-decoration: none; font-size: 0.82rem; font-weight: 800; text-align: center; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 0.2s;">
                    <span>View Detailed Statement &amp; Tranches</span>
                    <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                </a>
            </div>
        </div>

        {{-- =========================================================
           5.5 RECENT CLASSWORK & ASSIGNMENTS (Child Academic Tasks)
           ========================================================= --}}
        <div class="modern-panel-card" style="margin-bottom: 24px;">
            <div>
                <div class="modern-panel-header">
                    <h4>
                        <i data-lucide="clipboard-list" style="width: 18px; height: 18px; color: #07095a;"></i>
                        <span>{{ $student->first_name }}'s Recent Classwork &amp; Tasks</span>
                    </h4>
                    <span style="font-size: 0.75rem; font-weight: 800; color: #143a91; background: #eff6ff; padding: 3px 10px; border-radius: 9999px;">
                        Active Tasks: {{ $recentAssignments->count() }}
                    </span>
                </div>

                <div style="margin-top: 14px;">
                    @if($recentAssignments->isEmpty())
                        <div style="text-align: center; padding: 24px 16px; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                            <i data-lucide="check-circle" style="width: 28px; height: 28px; color: #16a34a; margin: 0 auto 6px auto; display: block;"></i>
                            <strong style="color: #07095a; font-size: 0.88rem; display: block;">All Caught Up!</strong>
                            <p style="color: #64748b; font-size: 0.78rem; margin: 4px 0 0 0;">No pending homework or tasks assigned for {{ $student->first_name }}.</p>
                        </div>
                    @else
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px;">
                            @foreach($recentAssignments as $task)
                                @php
                                    $submission = $task->submissions->first();
                                    $isDone = $submission && in_array($submission->status, ['done', 'graded']);
                                    $isPast = $task->isPastDue();
                                @endphp
                                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                                    <div>
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                            <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; color: #1e3a8a; background: #dbeafe; padding: 2px 8px; border-radius: 6px;">
                                                {{ $task->subjectAssignment->subject->name ?? 'Subject' }}
                                            </span>
                                            @if($isDone)
                                                <span style="font-size: 0.68rem; font-weight: 800; color: #15803d; background: #dcfce7; padding: 2px 8px; border-radius: 6px;">
                                                    ✓ {{ $submission->status === 'graded' ? 'Graded' : 'Submitted' }}
                                                </span>
                                            @elseif($isPast)
                                                <span style="font-size: 0.68rem; font-weight: 800; color: #b91c1c; background: #fee2e2; padding: 2px 8px; border-radius: 6px;">
                                                    Missing
                                                </span>
                                            @else
                                                <span style="font-size: 0.68rem; font-weight: 800; color: #b45309; background: #fef3c7; padding: 2px 8px; border-radius: 6px;">
                                                    Assigned
                                                </span>
                                            @endif
                                        </div>
                                        <strong style="font-size: 0.88rem; color: #07095a; display: block; line-height: 1.3;">
                                            {{ $task->title }}
                                        </strong>
                                        <p style="font-size: 0.74rem; color: #64748b; margin: 4px 0 0 0; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            {{ $task->instructions ?: ($task->description ?: 'No additional instructions provided.') }}
                                        </p>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 6px; font-size: 0.72rem; color: #64748b;">
                                        <span>
                                            <i data-lucide="user" style="width: 11px; height: 11px; vertical-align: middle;"></i>
                                            {{ $task->subjectAssignment->teacher->name ?? 'Faculty' }}
                                        </span>
                                        <span style="font-weight: 700; color: {{ $isPast && !$isDone ? '#b91c1c' : '#07095a' }};">
                                            <i data-lucide="clock" style="width: 11px; height: 11px; vertical-align: middle;"></i>
                                            Due {{ $task->due_date ? $task->due_date->format('M d, Y') : 'TBA' }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- =========================================================
           6. SECONDARY PANELS (Row 2: Events, Announcements, Messages)
           ========================================================= --}}
        <div class="workspace-three-col">
            {{-- Panel 1: Upcoming Events --}}
            <div class="modern-panel-card">
                <div>
                    <div class="modern-panel-header">
                        <h4>
                            <i data-lucide="calendar" style="width: 18px; height: 18px; color: #07095a;"></i>
                            <span>Upcoming Campus Events</span>
                        </h4>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 14px;">
                        @foreach($upcomingEvents as $evt)
                            <div class="event-item-box">
                                <div class="calendar-badge">
                                    <div class="month">{{ $evt->month }}</div>
                                    <div class="day">{{ $evt->day }}</div>
                                </div>
                                <div>
                                    <strong style="font-size: 0.82rem; color: #07095a; display: block; line-height: 1.2;">{{ $evt->title }}</strong>
                                    <span style="font-size: 0.72rem; color: #64748b; display: block; margin-top: 2px;">
                                        <i data-lucide="clock" style="width: 11px; height: 11px; vertical-align: middle;"></i> 
                                        {{ $evt->time }}
                                    </span>
                                    <span style="font-size: 0.72rem; color: #64748b; display: block;">
                                        <i data-lucide="map-pin" style="width: 11px; height: 11px; vertical-align: middle;"></i> 
                                        {{ $evt->location }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 10px; text-align: right;">
                    <a href="{{ route('home') }}#events" style="font-size: 0.78rem; font-weight: 800; color: #07095a; text-decoration: none;">
                        Full Calendar &rarr;
                    </a>
                </div>
            </div>

            {{-- Panel 2: School Announcements --}}
            <div class="modern-panel-card">
                <div>
                    <div class="modern-panel-header">
                        <h4>
                            <i data-lucide="megaphone" style="width: 18px; height: 18px; color: #07095a;"></i>
                            <span>Recent Bulletins</span>
                        </h4>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 14px;">
                        @forelse($announcements as $ann)
                            <a href="{{ route('parent.announcements.index') }}" style="text-decoration: none; display: flex; align-items: flex-start; gap: 10px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9;">
                                <div style="width: 32px; height: 32px; border-radius: 8px; background: #eff6ff; color: #07095a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i data-lucide="file-text" style="width: 15px; height: 15px;"></i>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <strong style="font-size: 0.8rem; color: #07095a; display: block; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $ann->title }}</strong>
                                    <span style="font-size: 0.7rem; color: #64748b; display: block; margin-top: 2px;">
                                        {{ $ann->published_at?->format('M d, Y') ?? $ann->created_at->format('M d, Y') }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <p style="color: #94a3b8; font-size: 0.78rem; margin: 0;">No announcements posted.</p>
                        @endforelse
                    </div>
                </div>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 10px; text-align: right;">
                    <a href="{{ route('parent.announcements.index') }}" style="font-size: 0.78rem; font-weight: 800; color: #07095a; text-decoration: none;">
                        All Bulletins &rarr;
                    </a>
                </div>
            </div>

            {{-- Panel 3: Direct Messages --}}
            <div class="modern-panel-card">
                <div>
                    <div class="modern-panel-header">
                        <h4>
                            <i data-lucide="message-square" style="width: 18px; height: 18px; color: #07095a;"></i>
                            <span>Teacher Desk</span>
                        </h4>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 14px;">
                        @forelse($messagesList as $item)
                            <a href="{{ route('parent.messages.index', ['teacher_id' => $item->teacher->id]) }}" style="text-decoration: none; display: flex; align-items: center; gap: 10px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9;">
                                <div style="width: 34px; height: 34px; border-radius: 50%; background: #07095a; color: #ffde1b; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.78rem; flex-shrink: 0; overflow: hidden;">
                                    @if($item->teacher->avatar_url)
                                        <img src="{{ $item->teacher->avatar_url }}" alt="{{ $item->teacher->name }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                                    @else
                                        {{ strtoupper(substr($item->teacher->first_name, 0, 1) . substr($item->teacher->last_name, 0, 1)) }}
                                    @endif
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <strong style="font-size: 0.8rem; color: #07095a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $item->teacher->name }}</strong>
                                        <span style="font-size: 0.68rem; color: #94a3b8;">{{ $item->last_message->created_at->format('M d') }}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-top: 2px;">
                                        <span style="font-size: 0.74rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;">
                                            {{ $item->last_message->message_text }}
                                        </span>
                                        @if($item->unread_count > 0)
                                            <span style="background: #cf0707; color: white; border-radius: 9999px; font-size: 0.62rem; font-weight: 800; padding: 1px 6px;">{{ $item->unread_count }}</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div style="text-align: center; padding: 20px 10px; color: #64748b; font-size: 0.78rem;">
                                <i data-lucide="message-square" style="width: 24px; height: 24px; color: #cbd5e1; margin-bottom: 6px;"></i>
                                <div>No open conversations. Inquire directly with your child's teachers.</div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 10px; text-align: right;">
                    <a href="{{ route('parent.messages.index') }}" style="font-size: 0.78rem; font-weight: 800; color: #07095a; text-decoration: none;">
                        Open Chat &rarr;
                    </a>
                </div>
            </div>
        </div>
    @endif

</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            lucide.createIcons();
        }
    });
</script>
@endsection
