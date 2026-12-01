@extends('layouts.dashboard')

@section('title', 'My Profile - Parent Portal')
@section('page_title', 'My Profile')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }

    .profile-page-container {
        max-width: 1140px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* Top Profile Header Card */
    .profile-banner-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1.5px solid #e2e8f0;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
    }

    .profile-banner-top {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        position: relative;
        padding: 30px 36px 30px 150px;
        min-height: 120px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .profile-banner-top::after {
        content: '';
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 280px;
        background-image: radial-gradient(rgba(255, 255, 255, 0.15) 1.5px, transparent 1.5px);
        background-size: 14px 14px;
        pointer-events: none;
    }

    .profile-avatar-floating-wrapper {
        position: absolute;
        left: 36px;
        bottom: -32px;
        z-index: 5;
    }

    .profile-avatar-circle-main {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        background: #07095a;
        color: #ffde1b;
        border: 4px solid #ffffff;
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 2.5rem;
        overflow: hidden;
    }
    .profile-avatar-circle-main img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }

    .profile-banner-name {
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 900;
        font-size: 1.65rem;
        margin: 0 0 6px;
        letter-spacing: -0.01em;
    }

    .profile-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(4px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 4px 14px;
        border-radius: 9999px;
        font-size: 0.8rem;
        font-weight: 700;
        width: fit-content;
    }

    .profile-banner-bottom {
        padding: 24px 36px 24px 150px;
        background: #ffffff;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }

    .meta-stat-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding-right: 16px;
        border-right: 1px solid #f1f5f9;
    }

    .meta-stat-item:last-child {
        border-right: none;
        padding-right: 0;
    }

    .meta-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(7, 9, 90, 0.08);
        border: 1px solid rgba(7, 9, 90, 0.12);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .meta-stat-label {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 2px;
    }

    .meta-stat-value {
        font-size: 0.88rem;
        font-weight: 800;
        color: #07095a;
        word-break: break-word;
        line-height: 1.3;
    }

    /* Content Cards */
    .content-box-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1.5px solid #e2e8f0;
        padding: 28px 32px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
    }

    .content-box-header {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 20px;
    }

    .content-box-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .content-box-title {
        font-family: var(--font-heading);
        font-weight: 900;
        font-size: 1.2rem;
        color: #07095a;
        margin: 0;
    }

    .content-box-subtitle {
        font-size: 0.84rem;
        color: #64748b;
        margin: 2px 0 0;
    }

    /* Child Item Card */
    .child-record-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 12px;
        transition: all 0.2s ease;
    }

    .child-record-card:last-child {
        margin-bottom: 0;
    }

    .child-record-card:hover {
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.06);
    }

    .child-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
        font-weight: 800;
        font-size: 0.88rem;
    }
    .child-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }

    .child-name {
        font-weight: 800;
        font-size: 1rem;
        color: #07095a;
        margin-bottom: 3px;
    }

    .child-meta-list {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.82rem;
        color: #64748b;
        flex-wrap: wrap;
    }

    .child-meta-highlight {
        color: #07095a;
        font-weight: 800;
    }

    .btn-action-outline {
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #07095a;
        font-weight: 800;
        font-size: 0.76rem;
        letter-spacing: 0.5px;
        padding: 8px 16px;
        border-radius: 9999px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .btn-action-outline:hover {
        background: #f8fafc;
        border-color: #07095a;
        color: #07095a;
    }

    .btn-action-navy {
        background: #07095a;
        border: 1.5px solid #07095a;
        color: #ffffff !important;
        font-weight: 800;
        font-size: 0.76rem;
        letter-spacing: 0.5px;
        padding: 8px 18px;
        border-radius: 9999px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.15);
    }

    .btn-action-navy:hover {
        background: #143a91;
        border-color: #143a91;
        color: #ffde1b !important;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
    }

    @media (max-width: 1023px) {
        .profile-banner-top {
            padding: 24px 20px 24px 130px;
        }
        .profile-avatar-floating-wrapper {
            left: 24px;
            bottom: -30px;
        }
        .profile-banner-bottom {
            padding: 24px 20px;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        .meta-stat-item:nth-child(2) {
            border-right: none;
        }
    }

    @media (max-width: 640px) {
        .profile-banner-top {
            padding: 22px 16px;
            text-align: center;
            align-items: center;
        }
        .profile-avatar-floating-wrapper {
            position: relative;
            left: auto;
            bottom: auto;
            margin-bottom: 12px;
        }
        .profile-avatar-circle-main {
            width: 80px;
            height: 80px;
            font-size: 2rem;
        }
        .profile-banner-name {
            font-size: 1.35rem;
        }
        .profile-banner-bottom {
            grid-template-columns: 1fr;
            padding: 18px 16px;
            gap: 12px;
        }
        .meta-stat-item {
            border-right: none;
            padding-right: 0;
        }
        .child-record-card {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media (max-width: 420px) {
        .profile-banner-top {
            padding: 16px 12px;
        }
        .profile-avatar-circle-main {
            width: 70px;
            height: 70px;
            font-size: 1.7rem;
        }
        .profile-banner-name {
            font-size: 1.2rem;
        }
        .profile-badge-pill {
            font-size: 0.74rem;
            padding: 3px 10px;
        }
        .profile-banner-bottom {
            padding: 14px 12px;
        }
    }
</style>

<div class="profile-page-container">
    {{-- Back Button --}}
    <div>
        <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <!-- 1. Top Profile Header Banner Card -->
    <div class="profile-banner-card">
        <div class="profile-banner-top">
            <div class="profile-avatar-floating-wrapper">
                <div class="profile-avatar-circle-main">
                    @if($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $parent ? $parent->full_name : $user->name }}">
                    @else
                        {{ strtoupper(substr($parent->first_name ?? $user->name, 0, 1)) }}
                    @endif
                </div>
            </div>
            <h2 class="profile-banner-name">{{ $parent ? $parent->full_name : $user->name }}</h2>
            <div class="profile-badge-pill">
                <i data-lucide="shield" style="width: 13px; height: 13px; color: #ffde1b;"></i> Registered Parent / Guardian
            </div>
        </div>

        <div class="profile-banner-bottom">
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="mail" style="width: 16px; height: 16px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Email Address</div>
                    <div class="meta-stat-value">{{ $user->email }}</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="phone" style="width: 16px; height: 16px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Phone Number</div>
                    <div class="meta-stat-value">{{ $parent->phone ?? 'Not set' }}</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="briefcase" style="width: 16px; height: 16px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Occupation</div>
                    <div class="meta-stat-value">{{ $parent->occupation ?? 'Not set' }}</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="map-pin" style="width: 16px; height: 16px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Home Address</div>
                    <div class="meta-stat-value">{{ $parent->address ?? 'Not set' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Linked Enrolled Children & Student Records Card -->
    <div class="content-box-card">
        <div class="content-box-header">
            <div class="content-box-icon">
                <i data-lucide="users" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 class="content-box-title">Linked Enrolled Children & Student Records</h3>
                <p class="content-box-subtitle">{{ $parent && $parent->students ? $parent->students->count() : 0 }} Registered Student Record{{ ($parent && $parent->students && $parent->students->count() > 1) ? 's' : '' }}</p>
            </div>
        </div>

        <div>
            @if($parent && $parent->students && $parent->students->count() > 0)
                @foreach($parent->students as $student)
                    <div class="child-record-card">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div class="child-avatar">
                                @if($student->avatar_url)
                                    <img src="{{ $student->avatar_url }}" alt="{{ $student->full_name }}">
                                @else
                                    {{ $student->initials }}
                                @endif
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <div class="child-name">{{ $student->full_name }}</div>
                                    @if($student->enrollment_status === 'enrolled')
                                        <span style="font-size: 0.68rem; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 1px 8px; border-radius: 999px; font-weight: 800;">Enrolled</span>
                                    @elseif($student->enrollment_status === 'dropped')
                                        <span style="font-size: 0.68rem; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 1px 8px; border-radius: 999px; font-weight: 800;">Dropped</span>
                                    @elseif($student->enrollment_status === 'transferred')
                                        <span style="font-size: 0.68rem; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 1px 8px; border-radius: 999px; font-weight: 800;">Transferred</span>
                                    @endif
                                </div>
                                <div class="child-meta-list">
                                    <span><i data-lucide="graduation-cap" style="width: 14px; height: 14px; vertical-align: -2px; color: #07095a;"></i> Grade: <strong class="child-meta-highlight">{{ $student->grade_level }}</strong></span>
                                    <span>•</span>
                                    <span><i data-lucide="file-text" style="width: 13px; height: 13px; vertical-align: -2px; color: #cf0707;"></i> LRN: <strong class="child-meta-highlight">{{ $student->lrn ?? 'N/A' }}</strong></span>
                                    <span>•</span>
                                    <span><i data-lucide="users" style="width: 13px; height: 13px; vertical-align: -2px; color: #64748b;"></i> {{ ucfirst($student->pivot->relationship ?? 'Child') }}</span>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <a href="{{ route('parent.grades.index', ['student_id' => $student->id]) }}" class="btn-action-outline">
                                <i data-lucide="file-text" style="width: 14px; height: 14px;"></i> VIEW GRADES
                            </a>
                            <a href="{{ route('parent.payments.index', ['student_id' => $student->id]) }}" class="btn-action-navy">
                                <i data-lucide="credit-card" style="width: 14px; height: 14px; color: #ffde1b;"></i> BILLING
                            </a>
                            <i data-lucide="chevron-right" style="width: 18px; height: 18px; color: #94a3b8; margin-left: 4px;"></i>
                        </div>
                    </div>
                @endforeach
            @else
                <div style="text-align: center; padding: 36px 20px; color: #64748b;">
                    <i data-lucide="user-x" style="width: 36px; height: 36px; color: #cf0707; margin-bottom: 8px;"></i>
                    <p style="margin: 0;">No linked student records found.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- 3. Account Security & Biometric 2FA Card -->
    <div class="content-box-card">
        <div class="content-box-header" style="justify-content: space-between; flex-wrap: wrap;">
            <div style="display: flex; align-items: flex-start; gap: 14px;">
                <div class="content-box-icon" style="background: rgba(7, 9, 90, 0.08); color: #07095a;">
                    <i data-lucide="shield-check" style="width: 20px; height: 20px;"></i>
                </div>
                <div>
                    <h3 class="content-box-title">Two-Factor Authentication &amp; Device Passkeys</h3>
                    <p class="content-box-subtitle">Hardware-bound platform biometrics (Touch ID, Face ID, Windows Hello PIN)</p>
                </div>
            </div>
            <div>
                @if(Auth::user()->hasWebauthnEnabled())
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; border-radius: 9999px; font-size: 0.76rem; font-weight: 800; text-transform: uppercase;">
                        <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> 2FA Active
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; background: #fef3c7; color: #b45309; border: 1px solid #fde68a; border-radius: 9999px; font-size: 0.76rem; font-weight: 800; text-transform: uppercase;">
                        <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> 2FA Not Set
                    </span>
                @endif
            </div>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div style="max-width: 620px;">
                <div style="font-weight: 800; font-size: 0.92rem; color: #07095a; margin-bottom: 4px;">
                    Biometric In-Device Protection
                </div>
                <div style="font-size: 0.82rem; color: #64748b; line-height: 1.45;">
                    Add your device screen-lock, fingerprint sensor, or facial scanner as a secondary verification factor. Whenever you log in, your browser verifies your presence securely without requiring SMS codes.
                </div>
            </div>
            <a href="{{ route('parent.settings.index') }}" class="btn-action-navy" style="white-space: nowrap;">
                <i data-lucide="key" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                {{ Auth::user()->hasWebauthnEnabled() ? 'MANAGE PASSKEYS' : 'SETUP BIOMETRIC 2FA' }}
            </a>
        </div>
    </div>
</div>
@endsection
