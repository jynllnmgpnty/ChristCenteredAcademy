@extends('layouts.dashboard')

@section('title', $student->full_name . ' - Student Profile')
@section('page_title', 'Student Profile')

@section('content')
<style>
    /* ─── CCA System Theme & Student Profile Hub ─── */
    .profile-module-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 1200px;
        margin: 0 auto;
        font-family: var(--font-body, 'Open Sans', sans-serif);
    }

    /* System Breadcrumbs */
    .system-crumbs {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .system-crumbs a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .system-crumbs a:hover {
        color: #07095a;
    }

    /* System Profile Header Card */
    .profile-header-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 24px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        position: relative;
        overflow: hidden;
    }
    .profile-header-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 6px;
        height: 100%;
        background: linear-gradient(180deg, #07095a 0%, #143a91 100%);
    }

    .profile-header-info {
        display: flex;
        align-items: center;
        gap: 18px;
    }
    .profile-avatar-box {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: linear-gradient(135deg, #07095a 0%, #1e3a8a 100%);
        color: #ffde1b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.5rem;
        font-weight: 800;
        border: 3.5px solid #ffde1b;
        box-sizing: border-box;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.22), 0 0 0 1px rgba(7, 9, 90, 0.15);
        flex-shrink: 0;
        overflow: hidden;
        position: relative;
    }
    .profile-avatar-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center top;
        display: block;
        border-radius: 50%;
    }

    .profile-header-title h1 {
        margin: 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: clamp(1.3rem, 2.3vw, 1.75rem);
        font-weight: 800;
        color: #07095a;
        letter-spacing: -0.01em;
    }
    .profile-meta-line {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 0.88rem;
        color: #64748b;
        margin-top: 6px;
    }
    .profile-meta-line .mono {
        font-family: monospace;
        font-weight: 700;
        color: #07095a;
        background: #f1f5f9;
        padding: 2px 7px;
        border-radius: 6px;
    }

    .profile-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* System Next-Step Notice Banner */
    .system-notice-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        border-radius: 12px;
        padding: 14px 20px;
        font-size: 0.88rem;
        border: 1px solid;
    }
    .system-notice-banner.notice-warning {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    .system-notice-banner.notice-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    /* System Profile Tabs Nav */
    .system-tabs-nav {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid #e2e8f0;
        overflow-x: auto;
        padding-bottom: 2px;
    }
    .system-tab-btn {
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 10px 18px;
        cursor: pointer;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        white-space: nowrap;
        margin-bottom: -2px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .system-tab-btn:hover {
        color: #07095a;
    }
    .system-tab-btn.active {
        color: #07095a;
        border-bottom-color: #07095a;
        font-weight: 800;
    }

    /* Tab Panes */
    .system-tab-pane {
        display: none;
        flex-direction: column;
        gap: 20px;
    }
    .system-tab-pane.active {
        display: flex;
    }

    /* System Cards */
    .card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.03);
    }
    .card-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 14px;
    }
    .card-title-bar h3 {
        margin: 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.05rem;
        font-weight: 800;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .profile-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr));
        gap: 20px;
    }

    /* Key-Value Definition List */
    .system-dl {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 12px 18px;
        margin: 0;
        font-size: 0.88rem;
    }
    .system-dl dt {
        font-family: var(--font-heading);
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding-top: 2px;
    }
    .system-dl dd {
        margin: 0;
        color: #1e293b;
        font-weight: 600;
        word-break: break-word;
    }

    /* Form Fields inside Cards */
    .system-form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .system-form-group label {
        font-family: var(--font-heading);
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #334155;
    }
    .system-form-group input,
    .system-form-group select {
        width: 100%;
        height: 42px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-size: 0.88rem;
        color: #1e293b;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .system-form-group input:focus,
    .system-form-group select:focus {
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
        outline: none;
    }

    /* Print View Only Sheet */
    @media print {
        .no-print, .system-crumbs, .system-tabs-nav, .profile-header-actions, .system-notice-banner, .topbar, .dashboard-footer {
            display: none !important;
        }
        .profile-module-wrap {
            max-width: 100% !important;
        }
    }
</style>

@php
    $primaryParent = $student->parents->first();
    $hasParent = !empty($primaryParent) || !empty($student->sis_guardian_email);
    $parentName = $primaryParent ? $primaryParent->full_name : $student->sis_guardian_name;
    $parentEmail = $primaryParent ? $primaryParent->email : $student->sis_guardian_email;
    $parentPhone = $primaryParent ? $primaryParent->phone : $student->guardian_phone;
    $relationship = $primaryParent ? ($primaryParent->pivot->relationship ?? 'Guardian') : ($student->guardian_relationship ?: 'Guardian');
    $isActivated = $student->isActivated();
    
    // Siblings sharing the same parent
    $siblings = collect();
    if ($primaryParent) {
        $siblings = $primaryParent->students->where('id', '!=', $student->id);
    }
@endphp

<div class="profile-module-wrap">
    {{-- Breadcrumbs & Back Link --}}
    <div class="system-crumbs no-print">
        <a href="{{ route('admin.students.index') }}">Students &amp; SIS</a>
        <i data-lucide="chevron-right" style="width: 13px; height: 13px;"></i>
        <span>{{ $student->full_name }}</span>
    </div>

    {{-- Profile Header Card --}}
    <div class="profile-header-card">
        <div class="profile-header-info">
            <div class="profile-avatar-box">
                @if($student->avatar_url)
                    <img src="{{ $student->avatar_url }}" alt="{{ $student->full_name }}" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                    <span style="display: none;">{{ $student->initials }}</span>
                @else
                    {{ $student->initials }}
                @endif
            </div>
            <div class="profile-header-title">
                <h1>{{ $student->full_name }}</h1>
                <div class="profile-meta-line">
                    <span>LRN: <span class="mono">{{ $student->lrn ?: 'N/A' }}</span></span>
                    <span>&bull;</span>
                    <span>ID: <span class="mono">{{ $student->student_number }}</span></span>
                    <span>&bull;</span>
                    <span>{{ $student->grade_level }} ({{ $student->section }})</span>
                    <span>&bull;</span>
                    @if($isActivated)
                        <span class="admin-badge badge-success">
                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> Activated
                        </span>
                    @elseif(!$hasParent)
                        <span class="admin-badge badge-danger">
                            <i data-lucide="alert-triangle" style="width: 12px; height: 12px;"></i> Missing Parent
                        </span>
                    @else
                        <span class="admin-badge badge-warning">
                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i> Pending Activation
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="profile-header-actions no-print">
            <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-outline btn-sm" target="_blank" title="Print official ID card">
                <i data-lucide="credit-card" style="width: 15px; height: 15px;"></i> ID Card
            </a>
            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-outline btn-sm">
                <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Details
            </a>
            <a href="{{ route('admin.students.information-sheet', $student) }}" target="_blank" class="btn btn-navy btn-sm" title="Print official 2-page Student Information Sheet">
                <i data-lucide="printer" style="width: 15px; height: 15px;"></i> Print Sheet
            </a>
        </div>
    </div>

    {{-- Next Step Action Notice Banner (when something is missing) --}}
    @if(!$hasParent)
        <div class="system-notice-banner notice-danger no-print">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="alert-circle" style="width: 20px; height: 20px; flex-shrink: 0; color: #b91c1c;"></i>
                <span><strong>No parent or guardian linked.</strong> Add or link a parent account to dispatch portal credentials.</span>
            </div>
            <button type="button" class="btn btn-sm btn-navy" onclick="switchProfileTab('Family')">
                <i data-lucide="user-plus" style="width: 14px; height: 14px;"></i> Add Parent Now
            </button>
        </div>
    @elseif(!$isActivated)
        <div class="system-notice-banner notice-warning no-print">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="clock" style="width: 20px; height: 20px; flex-shrink: 0; color: #b45309;"></i>
                <span><strong>Pending Portal Activation.</strong> Learner is officially enrolled. Portal login credentials have not yet been dispatched to <strong>{{ $parentEmail }}</strong>.</span>
            </div>
            <button type="button" class="btn btn-sm btn-gold" style="font-weight: 800;" onclick="switchProfileTab('Portal')">
                <i data-lucide="send" style="width: 14px; height: 14px;"></i> Dispatch Credentials
            </button>
        </div>
    @elseif($isActivated && $student->parentNeverLoggedIn())
        <div class="system-notice-banner notice-warning no-print" style="background: #fefce8; border-color: #fef08a;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="mail-check" style="width: 20px; height: 20px; flex-shrink: 0; color: #b45309;"></i>
                <span><strong>Parent Has Not Logged In Yet.</strong> Temporary credentials were dispatched to <strong>{{ $parentEmail }}</strong>. You can resend temporary credentials anytime until they log in.</span>
            </div>
            <button type="button" class="btn btn-sm btn-gold" style="font-weight: 800;" onclick="switchProfileTab('Portal')">
                <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> View / Resend
            </button>
        </div>
    @endif

    {{-- Profile Tabs Nav --}}
    <div class="system-tabs-nav no-print" role="tablist">
        <button type="button" class="system-tab-btn active" data-tab="Sheet" onclick="switchProfileTab('Sheet')">
            <i data-lucide="file-text" style="width: 15px; height: 15px;"></i> Official Information Sheet
        </button>
        <button type="button" class="system-tab-btn" data-tab="Overview" onclick="switchProfileTab('Overview')">
            <i data-lucide="user" style="width: 15px; height: 15px;"></i> Overview &amp; Bio
        </button>
        <button type="button" class="system-tab-btn" data-tab="Family" onclick="switchProfileTab('Family')">
            <i data-lucide="users" style="width: 15px; height: 15px;"></i> Family &amp; Guardians
            @if(!$hasParent)
                <span class="admin-badge badge-danger" style="font-size: 0.68rem; padding: 2px 6px;">Needs Parent</span>
            @endif
        </button>
        <button type="button" class="system-tab-btn" data-tab="Academics" onclick="switchProfileTab('Academics')">
            <i data-lucide="award" style="width: 15px; height: 15px;"></i> Academics
        </button>
        <button type="button" class="system-tab-btn" data-tab="Billing" onclick="switchProfileTab('Billing')">
            <i data-lucide="receipt" style="width: 15px; height: 15px;"></i> Billing &amp; Ledger
        </button>
        <button type="button" class="system-tab-btn" data-tab="Attendance" onclick="switchProfileTab('Attendance')">
            <i data-lucide="calendar-check" style="width: 15px; height: 15px;"></i> Attendance
        </button>
        <button type="button" class="system-tab-btn" data-tab="Portal" onclick="switchProfileTab('Portal')">
            <i data-lucide="shield-check" style="width: 15px; height: 15px;"></i> Portal Access
        </button>
    </div>

    {{-- TAB 0: OFFICIAL INFORMATION SHEET --}}
    <div class="system-tab-pane active" id="paneSheet">
        <div style="display: flex; justify-content: flex-end; margin-bottom: 8px;" class="no-print">
            <a href="{{ route('admin.students.information-sheet', $student) }}" target="_blank" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 8px;">
                <i data-lucide="printer" style="width: 15px; height: 15px;"></i> Open Full Printable View (2-Page Form)
            </a>
        </div>
        @include('admin.students.partials.information-sheet', ['student' => $student])
    </div>

    {{-- TAB 1: OVERVIEW --}}
    <div class="system-tab-pane" id="paneOverview">
        <div class="profile-card-grid">
            {{-- Learner Bio-data --}}
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="user" style="width: 18px; height: 18px; color: #07095a;"></i> Learner Information</h3>
                </div>
                <dl class="system-dl">
                    <dt>Full Name</dt>
                    <dd>{{ $student->full_name }}</dd>
                    <dt>LRN</dt>
                    <dd class="mono">{{ $student->lrn ?: 'Not registered' }}</dd>
                    <dt>Student ID</dt>
                    <dd class="mono">{{ $student->student_number }}</dd>
                    <dt>Gender</dt>
                    <dd>{{ $student->gender ? ucfirst($student->gender) : 'N/A' }}</dd>
                    <dt>Date of Birth</dt>
                    <dd>{{ $student->date_of_birth ? $student->date_of_birth->format('F d, Y') : 'N/A' }}</dd>
                    <dt>Residential Address</dt>
                    <dd>{{ $student->address ?: 'N/A' }}</dd>
                </dl>
            </div>

            {{-- Enrollment & Plan --}}
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="graduation-cap" style="width: 18px; height: 18px; color: #07095a;"></i> Enrollment &amp; School Year</h3>
                </div>
                <dl class="system-dl">
                    <dt>School Year</dt>
                    <dd>{{ $student->schoolYear?->name ?? 'Current Academic Year' }}</dd>
                    <dt>Grade Level</dt>
                    <dd>{{ $student->grade_level }}</dd>
                    <dt>Assigned Section</dt>
                    <dd>{{ $student->section }}</dd>
                    <dt>Enrollment Status</dt>
                    <dd style="text-transform: uppercase; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        @if($student->enrollment_status === 'enrolled')
                            <span class="admin-badge badge-success">Enrolled</span>
                        @elseif($student->enrollment_status === 'pending')
                            <span class="admin-badge badge-warning">Pending (Awaiting Activation)</span>
                        @elseif($student->enrollment_status === 'dropped')
                            <span class="admin-badge badge-danger">Dropped</span>
                        @elseif($student->enrollment_status === 'transferred')
                            <span class="admin-badge badge-info" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;">Transferred</span>
                        @else
                            <span class="admin-badge badge-navy">{{ ucfirst($student->enrollment_status) }}</span>
                        @endif
                    </dd>
                    <dt>PAYMENT PLAN</dt>
                    <dd>
                        {{ $student->payment_scheme_label }}
                        @if($student->discount_code)
                            <span class="admin-badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; margin-left: 6px; font-size: 0.72rem;">
                                <i data-lucide="tag" style="width: 11px; height: 11px;"></i> Code: {{ $student->discount_code }}
                            </span>
                        @endif
                    </dd>
                    <dt>Primary Parent</dt>
                    <dd>{{ $parentName ?: 'None Linked' }}</dd>
                </dl>
            </div>
        </div>

        {{-- Document Requirements Checklist --}}
        @php
            $checklist = is_array($student->document_checklist) ? $student->document_checklist : [];
            $checkItems = [
                'interview'          => 'Interview with School Head',
                'psa'                => 'Original PSA Birth Certificate',
                'photos'             => 'Two 2x2 Photos (White Background)',
                'sf9_kinder'         => 'Kindergarten Progress Report Card (SF9)',
                'eccd'               => 'ECCD Checklist',
                'kinder_certificate' => 'Kindergarten Certificate of Completion',
                'sf10_es'            => 'Learner Permanent Record (SF10-ES) / Form 137',
                'sf9_transferee'     => 'Original Report Card / Progress Report Card (SF9)',
                'sf10_transferee'    => 'Transcript of Records (SF10)',
            ];
        @endphp
        @if(!empty($checklist))
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="file-check" style="width: 18px; height: 18px; color: #07095a;"></i> Document Requirements Checklist:</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 8px 18px;">
                    @foreach($checkItems as $chkKey => $chkLabel)
                        @php
                            $val = strtolower($checklist[$chkKey] ?? 'no');
                        @endphp
                        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding: 6px 0;">
                            <span style="color: #334155; font-size: 0.85rem; font-weight: 500;">{{ $chkLabel }}</span>
                            @if($val === 'yes')
                                <span class="admin-badge badge-success" style="font-size: 0.72rem; padding: 2px 8px;">✓ Received</span>
                            @elseif($val === 'to_follow')
                                <span class="admin-badge badge-warning" style="font-size: 0.72rem; padding: 2px 8px;">⏳ To Follow</span>
                            @else
                                <span style="color: #94a3b8; font-size: 0.72rem; font-weight: 600;">— Not Submitted</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Archive Action Card --}}
        <div class="card" style="border-left: 4px solid #b45309; background: #fffdf5;">
            <div class="card-title-bar" style="border-bottom-color: #fef3c7;">
                <h3 style="color: #92400e;"><i data-lucide="archive" style="width: 18px; height: 18px; color: #b45309;"></i> Archive Learner Record</h3>
            </div>
            <p style="margin: 0 0 16px 0; font-size: 0.88rem; color: #78350f; line-height: 1.5;">
                Archiving hides this student from active enrollment rosters and grade calculations, while preserving all historical payments, grades, and DepEd records.
            </p>
            <div>
                <button type="button" class="btn btn-outline btn-sm" style="border-color: #fde68a; color: #92400e;" onclick="triggerArchive()">
                    <i data-lucide="archive" style="width: 14px; height: 14px;"></i> Archive this Student&hellip;
                </button>
            </div>
        </div>
    </div>

    {{-- TAB 2: FAMILY & GUARDIANS --}}
    <div class="system-tab-pane" id="paneFamily">
        {{-- Currently Linked Parent Card --}}
        @if($primaryParent)
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="heart-handshake" style="width: 18px; height: 18px; color: #07095a;"></i> Linked Parent / Guardian</h3>
                    <form method="POST" action="{{ route('admin.registration.unlink') }}" onsubmit="return confirm('Unlink this parent from learner?');">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="parent_id" value="{{ $primaryParent->id }}">
                        <button type="submit" class="btn btn-outline btn-sm" style="color: #cf0707; border-color: #fca5a5;">
                            <i data-lucide="unlink" style="width: 13px; height: 13px;"></i> Unlink Parent
                        </button>
                    </form>
                </div>
                <dl class="system-dl">
                    <dt>Parent Name</dt>
                    <dd>{{ $primaryParent->full_name }}</dd>
                    <dt>Relationship</dt>
                    <dd>
                        <form method="POST" action="{{ route('admin.registration.link') }}" style="display: flex; gap: 8px; align-items: center;">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <input type="hidden" name="parent_id" value="{{ $primaryParent->id }}">
                            <select name="relationship" onchange="this.form.submit()" class="admin-select-pill" style="height: 34px; padding: 0 10px; font-size: 0.82rem; min-width: 130px;">
                                <option value="Mother" {{ $relationship === 'Mother' ? 'selected' : '' }}>Mother</option>
                                <option value="Father" {{ $relationship === 'Father' ? 'selected' : '' }}>Father</option>
                                <option value="Guardian" {{ $relationship === 'Guardian' ? 'selected' : '' }}>Guardian</option>
                            </select>
                        </form>
                    </dd>
                    <dt>Email Address</dt>
                    <dd class="mono">{{ $primaryParent->email ?: 'No email recorded' }}</dd>
                    <dt>Phone / Mobile</dt>
                    <dd>{{ $primaryParent->phone ?: 'No phone recorded' }}</dd>
                    @if($siblings->count() > 0)
                        <dt>Also Linked To (Siblings)</dt>
                        <dd>
                            @foreach($siblings as $sib)
                                <a href="{{ route('admin.students.show', $sib) }}" style="color: #07095a; margin-right: 12px; font-weight: 700; text-decoration: underline;">
                                    {{ $sib->full_name }} ({{ $sib->grade_level }})
                                </a>
                            @endforeach
                        </dd>
                    @endif
                </dl>
            </div>
        @else
            <div class="card" style="text-align: center; padding: 36px 20px; background: #fffdf5; border-color: #fde68a;">
                <i data-lucide="user-x" style="width: 36px; height: 36px; color: #b45309; margin: 0 auto 10px auto;"></i>
                <h3 style="justify-content: center; color: #92400e; font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800; margin: 0;">No Parent Profile Linked</h3>
                <p style="margin: 6px 0 0 0; color: #78350f; font-size: 0.88rem;">
                    Link an existing registered parent profile or create a new family record below.
                </p>
            </div>
        @endif

        {{-- Link Existing Parent & Add New Parent Grid --}}
        <div class="profile-card-grid">
            {{-- Form 1: Link Existing Registered Parent --}}
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="link" style="width: 18px; height: 18px; color: #07095a;"></i> Link Existing Registered Parent</h3>
                </div>
                <form method="POST" action="{{ route('admin.registration.link') }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <div class="system-form-group">
                        <label>Select Parent / Guardian Account</label>
                        <select name="parent_id" required>
                            <option value="">-- Choose registered parent --</option>
                            @foreach($allParents as $p)
                                <option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->email ?: 'No email' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="system-form-group">
                        <label>Family Relationship</label>
                        <select name="relationship" required>
                            <option value="Mother">Mother</option>
                            <option value="Father">Father</option>
                            <option value="Guardian">Guardian</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700;">
                            <i data-lucide="link-2" style="width: 14px; height: 14px;"></i> Link Selected Parent
                        </button>
                    </div>
                </form>
            </div>

            {{-- Form 2: Add New Parent Profile --}}
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="user-plus" style="width: 18px; height: 18px; color: #07095a;"></i> Add New Parent Profile</h3>
                </div>
                <form method="POST" action="{{ route('admin.registration.link') }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <div class="system-form-group">
                        <label>Full Name</label>
                        <input type="text" name="new_parent_name" value="{{ $student->guardian_name }}" placeholder="e.g. Maria Santos" required>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div class="system-form-group">
                            <label>Parent Email (Gmail)</label>
                            <input type="email" name="new_parent_email" value="{{ $student->guardian_email }}" placeholder="email@gmail.com" required>
                        </div>
                        <div class="system-form-group">
                            <label>Mobile Number</label>
                            <input type="text" name="new_parent_phone" value="{{ $student->guardian_phone }}" placeholder="09XX XXX XXXX">
                        </div>
                    </div>
                    <div class="system-form-group">
                        <label>Relationship</label>
                        <select name="relationship">
                            <option value="Mother">Mother</option>
                            <option value="Father">Father</option>
                            <option value="Guardian">Guardian</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800;">
                            <i data-lucide="user-check" style="width: 14px; height: 14px;"></i> Add &amp; Link to Learner
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- TAB 3: ACADEMICS & GRADES --}}
    <div class="system-tab-pane" id="paneAcademics">
        <div class="card">
            <div class="card-title-bar">
                <div>
                    <h3><i data-lucide="award" style="width: 18px; height: 18px; color: #07095a;"></i> Academic Term Grades (3-Term System)</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.84rem; color: #64748b;">Official DepEd SF9 Learner Progress evaluation (1st, 2nd &amp; 3rd Term)</p>
                </div>
                <a href="{{ route('admin.reports.students.print', $student) }}" target="_blank" class="btn btn-navy btn-sm" style="font-weight: 700;">
                    <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Open Form 138 / SF9
                </a>
            </div>

            @php
                $grades = $student->grades;
                $gradeLevelQuery = in_array(strtolower((string) $student->grade_level), ['kinder', 'kindergarten'])
                    ? ['Kinder', 'Kindergarten']
                    : [$student->grade_level];
                $subjects = \App\Models\Subject::whereIn('grade_level', $gradeLevelQuery)
                    ->orderBy('name')
                    ->get();

                // Also include any subject that already has encoded grades for this student even if grade_level string differed
                $gradedSubjectIds = $grades->pluck('subject_id')->unique()->filter();
                if ($gradedSubjectIds->isNotEmpty()) {
                    $extraSubjects = \App\Models\Subject::whereIn('id', $gradedSubjectIds)
                        ->whereNotIn('id', $subjects->pluck('id'))
                        ->get();
                    $subjects = $subjects->concat($extraSubjects);
                }

                $finalSum = 0;
                $finalCount = 0;
                $t1Sum = 0;
                $t1Count = 0;
            @endphp

            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 540px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 12px 16px;">Subject</th>
                                <th style="padding: 12px 16px; text-align: center;">1st Term</th>
                                <th style="padding: 12px 16px; text-align: center;">2nd Term</th>
                                <th style="padding: 12px 16px; text-align: center;">3rd Term</th>
                                <th style="padding: 12px 16px; text-align: center;">Final</th>
                                <th style="padding: 12px 16px; text-align: center;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subjects as $sub)
                                @php
                                    $subjectGrades = $grades->where('subject_id', $sub->id);
                                    $t1Rec = $subjectGrades->firstWhere('quarter', 1);
                                    $t2Rec = $subjectGrades->firstWhere('quarter', 2);
                                    $t3Rec = $subjectGrades->firstWhere('quarter', 3);

                                    $t1Val = ($t1Rec && $t1Rec->grade_value !== null) ? (float) $t1Rec->grade_value : ($subjectGrades->first()?->first_quarter ?? null);
                                    $t2Val = ($t2Rec && $t2Rec->grade_value !== null) ? (float) $t2Rec->grade_value : ($subjectGrades->first()?->second_quarter ?? null);
                                    $t3Val = ($t3Rec && $t3Rec->grade_value !== null) ? (float) $t3Rec->grade_value : ($subjectGrades->first()?->third_quarter ?? null);

                                    $validTerms = array_filter([$t1Val, $t2Val, $t3Val], fn($v) => $v !== null && $v > 0);
                                    $finalVal = count($validTerms) > 0 ? round(array_sum($validTerms) / count($validTerms)) : null;

                                    if ($t1Val !== null && $t1Val > 0) {
                                        $t1Sum += $t1Val;
                                        $t1Count++;
                                    }
                                    if ($finalVal !== null && $finalVal > 0) {
                                        $finalSum += $finalVal;
                                        $finalCount++;
                                    }
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                                    <td style="padding: 12px 16px; font-weight: 700; color: #07095a;">{{ $sub->name }}</td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums; font-weight: 700; color: {{ $t1Val ? '#07095a' : '#94a3b8' }};">
                                        {{ $t1Val !== null ? round($t1Val) : '—' }}
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums; font-weight: 700; color: {{ $t2Val ? '#07095a' : '#94a3b8' }};">
                                        {{ $t2Val !== null ? round($t2Val) : '—' }}
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums; font-weight: 700; color: {{ $t3Val ? '#07095a' : '#94a3b8' }};">
                                        {{ $t3Val !== null ? round($t3Val) : '—' }}
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center; font-weight: 800; color: #07095a;">
                                        {{ $finalVal !== null ? $finalVal : '—' }}
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center;">
                                        @if($finalVal !== null)
                                            <span class="admin-badge" style="background: {{ $finalVal >= 75 ? '#dcfce7' : '#fee2e2' }}; color: {{ $finalVal >= 75 ? '#166534' : '#991b1b' }}; font-size: 0.72rem;">
                                                {{ $finalVal >= 75 ? 'Passed' : 'Failed' }}
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 28px; text-align: center; color: #94a3b8;">
                                        No subject grade entries have been recorded yet for this grade level.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    @forelse($subjects as $sub)
                        @php
                            $subjectGrades = $grades->where('subject_id', $sub->id);
                            $t1Rec = $subjectGrades->firstWhere('quarter', 1);
                            $t2Rec = $subjectGrades->firstWhere('quarter', 2);
                            $t3Rec = $subjectGrades->firstWhere('quarter', 3);

                            $t1Val = ($t1Rec && $t1Rec->grade_value !== null) ? (float) $t1Rec->grade_value : ($subjectGrades->first()?->first_quarter ?? null);
                            $t2Val = ($t2Rec && $t2Rec->grade_value !== null) ? (float) $t2Rec->grade_value : ($subjectGrades->first()?->second_quarter ?? null);
                            $t3Val = ($t3Rec && $t3Rec->grade_value !== null) ? (float) $t3Rec->grade_value : ($subjectGrades->first()?->third_quarter ?? null);

                            $validTerms = array_filter([$t1Val, $t2Val, $t3Val], fn($v) => $v !== null && $v > 0);
                            $finalVal = count($validTerms) > 0 ? round(array_sum($validTerms) / count($validTerms)) : null;
                        @endphp
                        <div class="portal-card-record">
                            <div class="portal-card-header">
                                <div class="portal-card-title">{{ $sub->name }}</div>
                                @if($finalVal !== null)
                                    <span style="font-weight: 800; color: #07095a; background: #eef2ff; padding: 3px 8px; border-radius: 6px; font-size: 0.8rem; border: 1px solid #c7d2fe;">
                                        Final: {{ $finalVal }} ({{ $finalVal >= 75 ? 'Passed' : 'Failed' }})
                                    </span>
                                @endif
                            </div>
                            <div class="portal-card-body">
                                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; text-align: center; background: #f8fafc; padding: 8px; border-radius: 8px; border: 1px solid #e2e8f0;">
                                    <div>
                                        <div style="font-size: 0.68rem; font-weight: 800; color: #64748b; text-transform: uppercase;">1st Term</div>
                                        <div style="font-size: 0.9rem; font-weight: 700; color: #07095a; margin-top: 2px;">{{ $t1Val !== null ? round($t1Val) : '—' }}</div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.68rem; font-weight: 800; color: #64748b; text-transform: uppercase;">2nd Term</div>
                                        <div style="font-size: 0.9rem; font-weight: 700; color: #07095a; margin-top: 2px;">{{ $t2Val !== null ? round($t2Val) : '—' }}</div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.68rem; font-weight: 800; color: #64748b; text-transform: uppercase;">3rd Term</div>
                                        <div style="font-size: 0.9rem; font-weight: 700; color: #07095a; margin-top: 2px;">{{ $t3Val !== null ? round($t3Val) : '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 24px; text-align: center; color: #94a3b8;">
                            No subject grade entries have been recorded yet for this grade level.
                        </div>
                    @endforelse
                </div>
            </div>

            @if($finalCount > 0)
                <div style="margin-top: 16px; padding: 12px 16px; background: #eff6ff; border-radius: 10px; border: 1px solid #bfdbfe; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-family: var(--font-heading); font-size: 0.82rem; font-weight: 700; text-transform: uppercase; color: #1e40af;">General Average (Across Recorded Subjects)</span>
                    <strong style="color: #07095a; font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800;">{{ number_format($finalSum / $finalCount, 2) }}</strong>
                </div>
            @endif
        </div>
    </div>

    {{-- TAB 4: BILLING & LEDGER --}}
    <div class="system-tab-pane" id="paneBilling">
        @php
            $fees = $student->studentFees;
            $payments = $student->payments;
            $totalAssessed = $fees->sum('total_amount');
            $totalPaid = $payments->sum('amount');
            $balance = max(0, $totalAssessed - $totalPaid);
        @endphp
        <div class="profile-card-grid">
            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="receipt" style="width: 18px; height: 18px; color: #07095a;"></i> Tuition Plan Overview</h3>
                </div>
                <dl class="system-dl">
                    <dt>Assigned Plan</dt>
                    <dd>
                        {{ $student->payment_scheme_label }}
                        @if($student->discount_code)
                            <span class="admin-badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; margin-left: 6px; font-size: 0.72rem;">
                                <i data-lucide="tag" style="width: 11px; height: 11px;"></i> Code: {{ $student->discount_code }}
                            </span>
                        @endif
                    </dd>
                    <dt>Total Assessed</dt>
                    <dd class="mono">₱ {{ number_format($totalAssessed, 2) }}</dd>
                    <dt>Total Paid</dt>
                    <dd class="mono" style="color: #047857;">₱ {{ number_format($totalPaid, 2) }}</dd>
                    <dt>Remaining Balance</dt>
                    <dd class="mono" style="color: {{ $balance > 0 ? '#b91c1c' : '#047857' }};">
                        ₱ {{ number_format($balance, 2) }}
                    </dd>
                </dl>
                <div style="margin-top: 18px; display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="{{ route('admin.payments.create', ['student_id' => $student->id]) }}" class="btn btn-navy btn-sm" style="font-weight: 700;">
                        <i data-lucide="plus-circle" style="width: 14px; height: 14px;"></i> Record Payment
                    </a>
                    <a href="{{ route('admin.students.accounting-file', $student->id) }}" class="btn btn-gold btn-sm" style="font-weight: 800; color: #07095a;">
                        <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Pupil's Accounting File
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-title-bar" style="display: flex; justify-content: space-between; align-items: center;">
                    <h3><i data-lucide="tags" style="width: 18px; height: 18px; color: #07095a;"></i> Applied Discounts</h3>
                    @if(isset($activeDiscounts) && $activeDiscounts->count() > 0)
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('applyDiscountModal').style.display='flex';" style="font-size: 0.75rem; padding: 4px 10px;">
                            + Apply Discount
                        </button>
                    @endif
                </div>
                @if($student->studentDiscounts && $student->studentDiscounts->count() > 0)
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach($student->studentDiscounts as $sd)
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #f8fafc; border-radius: 8px; border: 1px solid #f1f5f9; font-size: 0.85rem;">
                                <div>
                                    <strong style="color: #07095a;">{{ $sd->discount?->name ?? 'Discount' }}</strong>
                                    <div style="font-size: 0.75rem; color: #64748b;">
                                        {{ $sd->category ?: 'Assessment' }} • {{ $sd->is_percentage ? ($sd->discount_value . '% off') : ('₱' . number_format($sd->discount_value, 2)) }}
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="mono" style="font-weight: 800; color: #b91c1c;">-₱ {{ number_format($sd->calculated_amount, 2) }}</span>
                                    <form action="{{ route('admin.student-discounts.destroy', $sd) }}" method="POST" style="margin:0;" onsubmit="return confirm('Remove discount: {{ $sd->discount?->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="background:none; border:none; color: #dc2626; cursor: pointer; padding: 0;" title="Remove discount">×</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="margin: 0; font-size: 0.88rem; color: #94a3b8;">No discounts applied to this student.</p>
                @endif
            </div>

            <div class="card">
                <div class="card-title-bar">
                    <h3><i data-lucide="credit-card" style="width: 18px; height: 18px; color: #07095a;"></i> Recent Receipts</h3>
                </div>
                @if($payments->count() > 0)
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach($payments->take(4) as $p)
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9; font-size: 0.88rem;">
                                <div>
                                    <strong style="color: #07095a; font-family: var(--font-heading);">OR #{{ $p->or_number ?: 'N/A' }}</strong>
                                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">{{ $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('M d, Y') : 'Recent' }}</div>
                                </div>
                                <span class="mono" style="font-weight: 800; color: #047857;">+₱ {{ number_format($p->amount, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="margin: 0; font-size: 0.88rem; color: #94a3b8;">No payment transactions encoded yet.</p>
                @endif
            </div>

            <div class="card" style="grid-column: 1 / -1;">
                <div class="card-title-bar">
                    <h3><i data-lucide="file-text" style="width: 18px; height: 18px; color: #07095a;"></i> Student Financial Ledger &amp; Payment History</h3>
                </div>
                @if($fees->count() > 0)
                    <div style="overflow-x: auto;">
                        <table class="students-data-table" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Fee Item / Category</th>
                                    <th>Total Assessed</th>
                                    <th>Amount Paid</th>
                                    <th>Remaining Balance</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fees as $fee)
                                    <tr>
                                        <td><strong>{{ $fee->feeStructure?->name ?? 'Tuition Fee' }}</strong></td>
                                        <td class="mono">₱ {{ number_format($fee->total_amount, 2) }}</td>
                                        <td class="mono" style="color: #047857;">₱ {{ number_format($fee->amount_paid, 2) }}</td>
                                        <td class="mono" style="color: {{ $fee->balance > 0 ? '#b91c1c' : '#047857' }};">₱ {{ number_format($fee->balance, 2) }}</td>
                                        <td><span class="admin-badge badge-{{ $fee->status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($fee->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p style="margin: 0; font-size: 0.88rem; color: #94a3b8;">No assessed fees on record for this student.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- TAB 5: ATTENDANCE --}}
    <div class="system-tab-pane" id="paneAttendance">
        <div class="card">
            <div class="card-title-bar">
                <h3><i data-lucide="calendar-check" style="width: 18px; height: 18px; color: #07095a;"></i> Monthly Attendance Summary</h3>
            </div>
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 480px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 12px 16px;">Month</th>
                                <th style="padding: 12px 16px; text-align: center;">School Days</th>
                                <th style="padding: 12px 16px; text-align: center;">Days Present</th>
                                <th style="padding: 12px 16px; text-align: center;">Days Absent</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $months = ['August' => 21, 'September' => 22, 'October' => 20, 'November' => 21];
                            @endphp
                            @foreach($months as $mName => $days)
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                                    <td style="padding: 12px 16px; font-weight: 700; color: #07095a;">{{ $mName }}</td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums;">{{ $days }}</td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums; font-weight: 800; color: #047857;">{{ $days }}</td>
                                    <td style="padding: 12px 16px; text-align: center; font-variant-numeric: tabular-nums; color: #64748b;">0</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    @foreach($months as $mName => $days)
                        <div class="portal-card-record">
                            <div class="portal-card-header">
                                <div class="portal-card-title">{{ $mName }}</div>
                                <span style="font-size: 0.76rem; font-weight: 800; color: #047857; background: #ecfdf5; padding: 2px 8px; border-radius: 4px; border: 1px solid #a7f3d0;">
                                    {{ $days }} / {{ $days }} Present
                                </span>
                            </div>
                            <div class="portal-card-body">
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Total School Days:</span>
                                    <span class="portal-card-value font-semibold">{{ $days }} days</span>
                                </div>
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Days Absent:</span>
                                    <span class="portal-card-value font-semibold" style="color: #64748b;">0 days</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 6: PORTAL ACCESS & CREDENTIALS --}}
    <div class="system-tab-pane" id="panePortal">
        <div class="card">
            <div class="card-title-bar">
                <div>
                    <h3><i data-lucide="shield-check" style="width: 18px; height: 18px; color: #07095a;"></i> Dual Credentials Dispatch</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Both learner and parent credentials are transmitted synchronously</p>
                </div>
                @if($student->isPastData())
                    <button type="button" class="btn btn-outline btn-sm" disabled style="opacity: 0.55; cursor: not-allowed; background: #f8fafc; border-color: #cbd5e1; color: #64748b;" title="Activation disabled for past academic year records (historical data)">
                        <i data-lucide="lock" style="width: 14px; height: 14px;"></i>
                        <span>Past Data (Activation Disabled)</span>
                    </button>
                @else
                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                        @if($isActivated)
                            <input type="hidden" name="is_resend" value="1">
                        @endif
                        @if(!$isActivated)
                            <button type="submit" name="credential_target" value="both" class="btn btn-navy btn-sm" style="font-weight: 800;">
                                <i data-lucide="send" style="width: 14px; height: 14px;"></i>
                                <span>Activate &amp; Send Both</span>
                            </button>
                        @else
                            @if($student->parentNeverLoggedIn())
                                <button type="submit" name="credential_target" value="parent_only" class="btn btn-gold btn-sm" style="font-weight: 800; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);" title="Parent has not logged in yet. Resend temporary login credentials to parent without touching student account.">
                                    <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
                                    <span>Resend Parent Credentials</span>
                                </button>
                            @else
                                <button type="submit" name="credential_target" value="parent_only" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; border-color: #cbd5e1;" title="Parent already logged in. Send username and password reset recovery link without touching student account.">
                                    <i data-lucide="key-round" style="width: 14px; height: 14px;"></i>
                                    <span>Send Parent Reset Link</span>
                                </button>
                            @endif

                            @if($student->studentNeverLoggedIn())
                                <button type="submit" name="credential_target" value="student_only" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; border-color: #cbd5e1;" title="Resend student temporary credentials without touching parent account.">
                                    <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
                                    <span>Resend Student Pass</span>
                                </button>
                            @else
                                <button type="submit" name="credential_target" value="student_only" class="btn btn-outline btn-sm" style="font-weight: 700; color: #b45309; border-color: #fde68a;" title="Issue fresh temporary password for learner if they forgot their password." onclick="return confirm('Generate fresh temporary password for learner? Parent account will remain untouched.');">
                                    <i data-lucide="key" style="width: 14px; height: 14px;"></i>
                                    <span>Reset Student Pass</span>
                                </button>
                            @endif
                        @endif
                    </form>
                @endif
            </div>

            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 12px 16px;">Portal Account</th>
                                <th style="padding: 12px 16px;">Destination / Username</th>
                                <th style="padding: 12px 16px;">Access Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 14px 16px; font-weight: 700; color: #07095a;">Learner Account</td>
                                <td style="padding: 14px 16px;" class="mono">{{ $student->student_number }}</td>
                                <td style="padding: 14px 16px;">
                                    @if($student->studentHasLoggedIn())
                                        <span class="admin-badge badge-success">
                                            <i data-lucide="check-check" style="width: 12px; height: 12px;"></i> Learner Logged In
                                        </span>
                                    @elseif($isActivated)
                                        <span class="admin-badge badge-warning" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i> Pending First Login
                                        </span>
                                    @else
                                        <span class="admin-badge badge-warning">Pending Activation</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 14px 16px; font-weight: 700; color: #07095a;">Parent / Guardian Account</td>
                                <td style="padding: 14px 16px;" class="mono">{{ $parentEmail ?: 'No parent email linked' }}</td>
                                <td style="padding: 14px 16px;">
                                    @if($isActivated && $parentEmail)
                                        @if($student->parentNeverLoggedIn())
                                            <span class="admin-badge badge-warning" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                                <i data-lucide="mail-check" style="width: 12px; height: 12px;"></i> Sent (Not Logged In)
                                            </span>
                                        @else
                                            <span class="admin-badge badge-success">
                                                <i data-lucide="check-check" style="width: 12px; height: 12px;"></i> Parent Logged In
                                            </span>
                                        @endif
                                    @elseif(!$parentEmail)
                                        <span class="admin-badge badge-danger">Missing Email</span>
                                    @else
                                        <span class="admin-badge badge-warning">Pending Activation</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">Learner Account</div>
                                <div class="portal-card-subtitle mono">{{ $student->student_number }}</div>
                            </div>
                            @if($student->studentHasLoggedIn())
                                <span class="admin-badge badge-success" style="font-size: 0.68rem;">
                                    <i data-lucide="check-check" style="width: 11px; height: 11px;"></i> Learner Logged In
                                </span>
                            @elseif($isActivated)
                                <span class="admin-badge badge-warning" style="font-size: 0.68rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                    <i data-lucide="clock" style="width: 11px; height: 11px;"></i> Pending First Login
                                </span>
                            @else
                                <span class="admin-badge badge-warning">Pending Activation</span>
                            @endif
                        </div>
                    </div>

                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">Parent / Guardian Account</div>
                                <div class="portal-card-subtitle mono">{{ $parentEmail ?: 'No parent email linked' }}</div>
                            </div>
                            @if($isActivated && $parentEmail)
                                @if($student->parentNeverLoggedIn())
                                    <span class="admin-badge badge-warning" style="font-size: 0.68rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                        <i data-lucide="mail-check" style="width: 11px; height: 11px;"></i> Sent (Not Logged In)
                                    </span>
                                @else
                                    <span class="admin-badge badge-success" style="font-size: 0.68rem;">
                                        <i data-lucide="check-check" style="width: 11px; height: 11px;"></i> Parent Logged In
                                    </span>
                                @endif
                            @elseif(!$parentEmail)
                                <span class="admin-badge badge-danger">Missing Email</span>
                            @else
                                <span class="admin-badge badge-warning">Pending Activation</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
        </div>
    </div>
</div>

<script>
    function switchProfileTab(tabName) {
        document.querySelectorAll('.system-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tabName);
        });
        document.querySelectorAll('.system-tab-pane').forEach(pane => {
            pane.classList.toggle('active', pane.id === `pane${tabName}`);
        });
        window.location.hash = tabName;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const hash = window.location.hash.replace('#', '');
        if (hash && document.getElementById(`pane${hash}`)) {
            switchProfileTab(hash);
        }
    });

    function triggerArchive() {
        if (!confirm('Archive this student record? Historical payments and grades will remain intact.')) return;
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch("{{ route('admin.students.destroy', $student) }}", {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ action: 'archive' })
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message || 'Student archived.');
            window.location.href = "{{ route('admin.students.index') }}";
        });
    }
</script>

{{-- Modal: Apply Discount Policy --}}
@if(isset($activeDiscounts) && $activeDiscounts->count() > 0)
<div id="applyDiscountModal" style="display:none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1100; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #fff; border-radius: 14px; width: 100%; max-width: 540px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-weight: 800; font-size: 1.15rem;">Apply Discount Policies</h3>
                <p style="margin: 2px 0 0 0; font-size: 0.76rem; color: #64748b;">Select one or more discount policies to apply to {{ $student->full_name }}.</p>
            </div>
            <button type="button" onclick="document.getElementById('applyDiscountModal').style.display='none';" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <form action="{{ route('admin.students.apply-discount', $student) }}" method="POST">
            @csrf
            <div style="margin-bottom: 14px;">
                <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 8px; color: #07095a;">Select Policies <span style="color: #dc2626;">*</span></label>
                <div style="max-height: 260px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 10px; background: #f8fafc;">
                    @foreach($activeDiscounts as $ad)
                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; cursor: pointer; transition: all 0.15s ease;">
                            <input type="checkbox" name="discount_ids[]" value="{{ $ad->id }}" style="margin-top: 3px; accent-color: #07095a; width: 16px; height: 16px; cursor: pointer;">
                            <div style="flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">{{ $ad->name }}</div>
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                    <span style="font-family: monospace; font-weight: 700; color: #1e3a8a; background: #e0e7ff; padding: 1px 6px; border-radius: 4px;">{{ $ad->code }}</span>
                                    • {{ $ad->isPercentage() ? ($ad->amount . '% off') : ('₱' . number_format($ad->amount, 2) . ' off') }} on {{ $ad->applies_to_category ?: 'Assessment' }}
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 6px; color: #07095a;">Remarks / Reference Notes</label>
                <input type="text" name="remarks" placeholder="e.g. Approved sibling discount" class="form-control" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem;">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="document.getElementById('applyDiscountModal').style.display='none';" class="btn" style="background: #e2e8f0; color: #334155; font-weight: 700; border-radius: 8px;">Cancel</button>
                <button type="submit" class="btn btn-navy" style="font-weight: 800; border-radius: 8px; padding: 8px 18px;">Apply to Student</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
