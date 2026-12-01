@extends('layouts.dashboard')

@section('title', 'My Profile - Faculty Portal')
@section('page_title', 'My Profile')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #07095a;
        font-weight: 700;
        font-size: 0.86rem;
        text-decoration: none;
        padding: 8px 16px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 20px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(7, 9, 90, 0.04);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        transform: translateX(-3px);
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
        border: 1px solid #e2e8f0;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
    }

    .profile-banner-top {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        position: relative;
        padding: 32px 36px 32px 150px;
        min-height: 125px;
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
        background-image: radial-gradient(rgba(255, 255, 255, 0.16) 1.5px, transparent 1.5px);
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
        color: #ffffff;
        border: 4px solid #ffffff;
        box-shadow: 0 8px 22px rgba(7, 9, 90, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 2.4rem;
        outline: 2px solid #ffde1b;
    }

    .profile-avatar-circle-main img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .profile-banner-name {
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 1.7rem;
        margin: 0 0 6px;
        letter-spacing: -0.01em;
    }

    .profile-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 4px 14px;
        border-radius: 20px;
        font-size: 0.82rem;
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
        background: rgba(7, 9, 90, 0.05);
        border: 1px solid #e2e8f0;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .meta-stat-label {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 2px;
    }

    .meta-stat-value {
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
        word-break: break-word;
        line-height: 1.3;
    }

    /* Content Cards */
    .content-box-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        padding: 28px 32px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.03);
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
        background: rgba(7, 9, 90, 0.06);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .content-box-title {
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 1.2rem;
        color: #07095a;
        margin: 0;
    }

    .content-box-subtitle {
        font-size: 0.84rem;
        color: #64748b;
        margin: 2px 0 0;
    }

    /* Faculty Privileges Cards */
    .privilege-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        transition: all 0.2s ease;
    }

    .privilege-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.05);
        transform: translateY(-2px);
    }

    .privilege-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(7, 9, 90, 0.06);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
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
    <a href="{{ route('teacher.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Dashboard
    </a>

    <!-- 1. Top Profile Header Banner Card -->
    <div class="profile-banner-card">
        <div class="profile-banner-top">
            <div class="profile-avatar-floating-wrapper">
                <div class="profile-avatar-circle-main">
                    @if(Auth::user()->avatar_url)
                        <img src="{{ Auth::user()->avatar_url }}" alt="{{ $user->name }}">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
            </div>
            <h2 class="profile-banner-name">{{ $user->name }}</h2>
            <div class="profile-badge-pill">
                <i data-lucide="shield" style="width: 13px; height: 13px; color: #ffde1b;"></i> Licensed Faculty Instructor
            </div>
        </div>

        <div class="profile-banner-bottom">
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="mail" style="width: 17px; height: 17px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Email Address</div>
                    <div class="meta-stat-value">{{ $user->email }}</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="award" style="width: 17px; height: 17px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Designation</div>
                    <div class="meta-stat-value">Academic Teacher</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="shield-check" style="width: 17px; height: 17px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Account Status</div>
                    <div class="meta-stat-value" style="color: #07095a;">Active Faculty</div>
                </div>
            </div>
            <div class="meta-stat-item">
                <div class="meta-stat-icon">
                    <i data-lucide="calendar" style="width: 17px; height: 17px;"></i>
                </div>
                <div>
                    <div class="meta-stat-label">Member Since</div>
                    <div class="meta-stat-value">{{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Portal Privileges & Academic Access Card -->
    <div class="content-box-card">
        <div class="content-box-header">
            <div class="content-box-icon">
                <i data-lucide="award" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 class="content-box-title">Portal Privileges & Academic Access</h3>
                <p class="content-box-subtitle">Authorized permissions and instructional consoles enabled for your faculty account.</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div>
                <div class="privilege-card">
                    <div class="privilege-icon-box">
                        <i data-lucide="pen-line" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <strong style="display:block; font-size: 0.92rem; color: #07095a;">Grade Encoding</strong>
                        <small style="color: #64748b;">Quarterly grade entry and CSV evaluation import</small>
                    </div>
                </div>
            </div>
            <div>
                <div class="privilege-card">
                    <div class="privilege-icon-box">
                        <i data-lucide="clipboard-list" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <strong style="display:block; font-size: 0.92rem; color: #07095a;">Assignments Console</strong>
                        <small style="color: #64748b;">Create classwork and record student task completion</small>
                    </div>
                </div>
            </div>
            <div>
                <div class="privilege-card">
                    <div class="privilege-icon-box">
                        <i data-lucide="message-square" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <strong style="display:block; font-size: 0.92rem; color: #07095a;">Parent Direct Messaging</strong>
                        <small style="color: #64748b;">Direct consultation channel with parents & guardians</small>
                    </div>
                </div>
            </div>
            <div>
                <div class="privilege-card">
                    <div class="privilege-icon-box">
                        <i data-lucide="shield-check" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <strong style="display:block; font-size: 0.92rem; color: #07095a;">Multi-Portal Auth</strong>
                        <small style="color: #64748b;">Encrypted security credentials and session protection</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
