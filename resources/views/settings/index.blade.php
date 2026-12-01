@extends('layouts.dashboard')

@section('title', 'Account Settings & Security - Christ-Centered Academy')
@section('page_title', 'Account Settings & Security')

@section('content')
<style>
    .settings-container {
        max-width: 1040px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* Hero Banner */
    .settings-hero-card {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        border-radius: 20px;
        padding: 30px 36px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(7, 9, 90, 0.12);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .settings-hero-card::after {
        content: '';
        position: absolute;
        right: -30px;
        top: -30px;
        width: 160px;
        height: 160px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.15) 0%, rgba(255, 222, 27, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .settings-hero-left {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .settings-avatar-wrap {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        background: #ffffff;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        font-weight: 900;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border: 2px solid rgba(255, 222, 27, 0.5);
        overflow: hidden;
    }

    .settings-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .settings-user-info h2 {
        margin: 0 0 6px 0;
        font-size: 1.4rem;
        font-weight: 800;
        color: #ffffff;
    }

    .settings-user-info p {
        margin: 0;
        font-size: 0.88rem;
        color: rgba(255, 255, 255, 0.85);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .portal-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        background: rgba(255, 222, 27, 0.2);
        color: #ffde1b;
        border: 1px solid rgba(255, 222, 27, 0.4);
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    /* Content Cards */
    .cca-settings-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        overflow: hidden;
    }

    .cca-card-header {
        padding: 22px 28px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .cca-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .cca-card-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(7, 9, 90, 0.06);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .cca-card-icon.gold {
        background: rgba(212, 168, 67, 0.12);
        color: #b8922e;
    }

    .cca-card-title {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
        color: #07095a;
    }

    .cca-card-desc {
        margin: 2px 0 0 0;
        font-size: 0.82rem;
        color: #64748b;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .status-pill.active {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
    }

    .status-pill.inactive {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .cca-card-body {
        padding: 28px;
    }

    /* 2FA Info Notice */
    .twofa-info-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #07095a;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
        font-size: 0.86rem;
        color: #334155;
        line-height: 1.5;
    }

    /* Device List */
    .device-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 24px;
    }

    .device-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        background: #fcfdfe;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        transition: all 0.2s ease;
    }

    .device-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    .device-item-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .device-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #eef2ff;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .device-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .device-meta {
        font-size: 0.78rem;
        color: #64748b;
    }

    /* Buttons */
    .btn-register-2fa {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: #07095a;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.9rem;
        padding: 12px 24px;
        border-radius: 12px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);
    }

    .btn-register-2fa:hover {
        background: #143a91;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(7, 9, 90, 0.2);
    }

    .btn-register-2fa:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .btn-remove-device {
        background: transparent;
        color: #dc2626;
        border: 1px solid #fecaca;
        font-weight: 700;
        font-size: 0.78rem;
        padding: 8px 14px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-remove-device:hover {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    .btn-deactivate-all {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #cbd5e1;
        font-weight: 700;
        font-size: 0.82rem;
        padding: 10px 18px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-deactivate-all:hover {
        background: #fee2e2;
        color: #dc2626;
        border-color: #fca5a5;
    }

    /* Modal / Toast feedback */
    .status-alert-box {
        padding: 14px 18px;
        border-radius: 10px;
        font-size: 0.85rem;
        margin-bottom: 20px;
        display: none;
    }
    .status-alert-box.success {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        display: block;
    }
    .status-alert-box.error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        display: block;
    }
</style>

<div class="settings-container">
    <div>
        <a href="{{ route($portalMeta['dashboard_route']) }}" class="portal-back-btn" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: #07095a; font-weight: 800; font-size: 0.82rem; padding: 8px 16px; background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 9999px; transition: all 0.2s ease;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to {{ $portalMeta['name'] }} Dashboard</span>
        </a>
    </div>

    {{-- Hero Identity Card --}}
    <div class="settings-hero-card">
        <div class="settings-hero-left">
            <div class="settings-avatar-wrap">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="settings-avatar-img">
                @else
                    {{ strtoupper(substr($user->first_name ?: $user->name, 0, 1)) }}
                @endif
            </div>
            <div class="settings-user-info">
                <h2>{{ $user->first_name ? $user->first_name . ' ' . $user->last_name : $user->name }}</h2>
                <p>
                    <span class="portal-badge">
                        <i data-lucide="shield" style="width: 12px; height: 12px;"></i>
                        {{ $portalMeta['badge'] }}
                    </span>
                    <span>&bull;</span>
                    <span>{{ $user->email }}</span>
                    @if($user->student_id_number)
                        <span>&bull;</span>
                        <span>ID: {{ $user->student_id_number }}</span>
                    @endif
                </p>
            </div>
        </div>
        <div>
            <a href="{{ route('password.change') }}" class="btn-register-2fa" style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); font-size: 0.84rem; padding: 10px 18px;">
                <i data-lucide="key" style="width: 16px; height: 16px;"></i>
                Change Password
            </a>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="status-alert-box success">
            <i data-lucide="check-circle-2" style="width:16px;height:16px;display:inline-block;vertical-align:-2px;margin-right:6px;"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="status-alert-box error">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;display:inline-block;vertical-align:-2px;margin-right:6px;"></i>
            {{ session('error') }}
        </div>
    @endif
    <div id="jsStatusBox" class="status-alert-box"></div>

    {{-- Phone Push Notifications (e-CCA App) Card --}}
    @include('partials.pwa-push-subscription')

    {{-- Interactive Portal Tour Card (Only for Student, Parent, and Faculty) --}}
    @if(!Auth::user()->isAdmin())
        <div class="cca-settings-card" id="tourSettingsCard">
            <div class="cca-card-header" style="flex-wrap: wrap; gap: 14px;">
                <div class="cca-card-title-group">
                    <div class="cca-card-icon" style="background: rgba(255, 222, 27, 0.15); color: #b45309;">
                        <i data-lucide="compass" style="width: 22px; height: 22px;"></i>
                    </div>
                    <div>
                        <h3 class="cca-card-title">Interactive Portal Tour &amp; Feature Walkthrough</h3>
                        <p class="cca-card-desc">Need a refresher on your portal navigation and tools? Launch the interactive spotlight walkthrough at any time.</p>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-outline" id="btnRestartTourSettings" onclick="if(window.ccaStartPortalTour){window.ccaStartPortalTour(true);}" style="display:inline-flex; align-items:center; gap:6px; font-weight:700;">
                        <i data-lucide="play-circle" style="width: 16px; height: 16px;"></i>
                        <span>Start Interactive Tour</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Two-Factor Authentication Card (WebAuthn / Passkeys) --}}
    <div class="cca-settings-card">
        <div class="cca-card-header">
            <div class="cca-card-title-group">
                <div class="cca-card-icon">
                    <i data-lucide="fingerprint" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <h3 class="cca-card-title">In-Device Biometric 2FA (Touch ID, Face ID, Windows Hello)</h3>
                    <p class="cca-card-desc">Passwordless second factor authentication stored directly on your physical hardware.</p>
                </div>
            </div>
            <div>
                @if($webauthnKeys->count() > 0)
                    <span class="status-pill active">
                        <i data-lucide="shield-check" style="width: 14px; height: 14px;"></i>
                        2FA Active ({{ $webauthnKeys->count() }} device{{ $webauthnKeys->count() > 1 ? 's' : '' }})
                    </span>
                @else
                    <span class="status-pill inactive">
                        <i data-lucide="shield-off" style="width: 14px; height: 14px;"></i>
                        2FA Disabled
                    </span>
                @endif
            </div>
        </div>

        <div class="cca-card-body">
            <div class="twofa-info-box">
                <strong>How does In-Device 2FA work?</strong><br>
                When activated, after entering your password at login, your browser will prompt you to scan your <strong>Fingerprint (Touch ID)</strong>, <strong>Face Recognition (Face ID)</strong>, or enter your <strong>Windows Hello PIN / Phone screen lock</strong> before releasing your portal session. No SMS codes or third-party authenticator apps are required.
            </div>

            {{-- Registered Devices List --}}
            @if($webauthnKeys->count() > 0)
                <h4 style="font-size: 0.88rem; font-weight: 800; color: #07095a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="laptop" style="width: 16px; height: 16px;"></i>
                    Registered Authenticators
                </h4>
                <div class="device-list">
                    @foreach($webauthnKeys as $key)
                        <div class="device-item">
                            <div class="device-item-left">
                                <div class="device-icon">
                                    <i data-lucide="shield-check" style="width: 22px; height: 22px;"></i>
                                </div>
                                <div>
                                    <div class="device-name">{{ $key->name ?: 'Trusted Device (' . $loop->iteration . ')' }}</div>
                                    <div class="device-meta">
                                        Enrolled on {{ $key->created_at ? $key->created_at->format('M d, Y · h:i A') : 'Recently' }}
                                    </div>
                                </div>
                            </div>
                            <div>
                                <form method="POST" action="{{ route('settings.webauthn.destroy', $key->id) }}" onsubmit="return confirm('Remove this device authenticator from your account?');" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-remove-device">
                                        <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        Remove Device
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Actions --}}
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-top: 10px;">
                <button type="button" id="btnRegisterPasskey" class="btn-register-2fa">
                    <i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i>
                    {{ $webauthnKeys->count() > 0 ? 'Register Another Device' : 'Activate Biometric 2FA On This Device' }}
                </button>

                @if($webauthnKeys->count() > 0)
                    <form method="POST" action="{{ route('settings.webauthn.clear') }}" onsubmit="return confirm('Disable Two-Factor Authentication and remove all registered devices?');" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-deactivate-all">
                            <i data-lucide="shield-alert" style="width: 14px; height: 14px; display:inline-block; vertical-align:-2px; margin-right:4px;"></i>
                            Deactivate 2FA Completely
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Account Security & Login Safety Guidelines --}}
    <div class="cca-settings-card">
        <div class="cca-card-header">
            <div class="cca-card-title-group">
                <div class="cca-card-icon gold">
                    <i data-lucide="shield-alert" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <h3 class="cca-card-title">Security Recommendations & Safety Tips</h3>
                    <p class="cca-card-desc">Protecting your Christ-Centered Academy academic and administrative profile.</p>
                </div>
            </div>
        </div>
        <div class="cca-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">🔒</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Device Privacy</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">Never enroll biometric credentials on shared public laboratory computers or internet cafes.</p>
                    </div>
                </div>

                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">📱</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Hardware Upgrades</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">If upgrading your laptop or mobile phone, register the new device before wiping the previous one, or request an administrator reset.</p>
                    </div>
                </div>

                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">🔑</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Password Hygiene</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">Maintain a strong, unique password of at least 8 characters with numbers and symbols to complement your biometric factor.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- WebAuthn Client-Side Handshake Script --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const registerBtn = document.getElementById('btnRegisterPasskey');
    const statusBox = document.getElementById('jsStatusBox');

    function showStatus(message, isSuccess = true) {
        statusBox.className = 'status-alert-box ' + (isSuccess ? 'success' : 'error');
        statusBox.innerHTML = (isSuccess ? '✓ ' : '⚠ ') + message;
        statusBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Helper: Buffer <-> Base64
    function bufferToBase64(buffer) {
        let binary = '';
        const bytes = new Uint8Array(buffer);
        const len = bytes.byteLength;
        for (let i = 0; i < len; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return window.btoa(binary)
            .replace(/\+/g, '-')
            .replace(/\//g, '_')
            .replace(/=+$/, '');
    }

    function base64ToBuffer(base64) {
        if (!base64) return new ArrayBuffer(0);
        if (base64 instanceof ArrayBuffer) return base64;
        if (ArrayBuffer.isView(base64)) return base64.buffer;
        let str = String(base64).replace(/-/g, '+').replace(/_/g, '/');
        while (str.length % 4) {
            str += '=';
        }
        const binary = window.atob(str);
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes.buffer;
    }

    if (registerBtn) {
        registerBtn.addEventListener('click', async function() {
            // Check browser WebAuthn support
            if (!window.PublicKeyCredential) {
                showStatus('Your current web browser does not support WebAuthn biometric security.', false);
                return;
            }

            // Verify in-device platform authenticator availability
            try {
                const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
                if (!available) {
                    showStatus('No in-device biometric sensor (Touch ID, Face ID, or Windows Hello PIN) was detected on this hardware.', false);
                    return;
                }
            } catch (e) {
                console.warn('Platform authenticator check error:', e);
            }

            const deviceNickname = prompt(
                'Enter a nickname for this device (e.g., MacBook Touch ID, Work Laptop Windows Hello, iPhone Face ID):',
                'My Primary Device'
            );

            if (deviceNickname === null) {
                return; // User cancelled prompt
            }

            registerBtn.disabled = true;
            registerBtn.innerHTML = '<i data-lucide="loader-2" class="animate-spin" style="width:18px;height:18px;"></i> Waiting for biometric scan...';
            if (window.lucide) lucide.createIcons();

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                // 1. Fetch registration challenge options from backend
                const optionsRes = await fetch('{{ route("webauthn.store.options") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                if (!optionsRes.ok) {
                    let errDetail = 'Failed to obtain authentication challenge from server.';
                    try {
                        const errJson = await optionsRes.json();
                        if (errJson.message) errDetail = errJson.message;
                    } catch (_) {}
                    throw new Error(errDetail);
                }

                const resJson = await optionsRes.json();
                const options = resJson.publicKey ? resJson.publicKey : resJson;

                // Decode challenge & user id
                if (options.challenge) {
                    options.challenge = base64ToBuffer(options.challenge);
                }
                if (options.user && options.user.id) {
                    options.user.id = base64ToBuffer(options.user.id);
                }

                if (options.excludeCredentials) {
                    options.excludeCredentials = options.excludeCredentials.map(cred => {
                        cred.id = base64ToBuffer(cred.id);
                        return cred;
                    });
                }

                // Force platform attachment & universal 'none' attestation for cross-platform (Android/iOS/Windows) compatibility
                options.authenticatorSelection = options.authenticatorSelection || {};
                options.authenticatorSelection.authenticatorAttachment = 'platform';
                options.authenticatorSelection.userVerification = 'required';
                options.authenticatorSelection.residentKey = 'preferred';
                options.attestation = 'none';

                // 2. Trigger native OS biometric prompt
                const credential = await navigator.credentials.create({
                    publicKey: options
                });

                if (!credential) {
                    throw new Error('Biometric registration was cancelled or timed out.');
                }

                let transports = [];
                if (credential.response && typeof credential.response.getTransports === 'function') {
                    try {
                        transports = credential.response.getTransports() || [];
                    } catch (_) {}
                }

                // 3. Encode response and submit to store
                const credentialPayload = {
                    id: credential.id,
                    type: credential.type,
                    rawId: bufferToBase64(credential.rawId),
                    response: {
                        clientDataJSON: bufferToBase64(credential.response.clientDataJSON),
                        attestationObject: bufferToBase64(credential.response.attestationObject),
                        transports: transports
                    },
                    name: deviceNickname.trim() || 'My Device'
                };

                const storeRes = await fetch('{{ route("webauthn.store") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(credentialPayload)
                });

                if (storeRes.ok) {
                    showStatus('Biometric device registered successfully! Reloading...', true);
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    const errData = await storeRes.json().catch(() => ({}));
                    let errorMsg = 'Failed to verify and store biometric authenticator.';
                    if (errData.message) {
                        errorMsg = errData.message;
                    }
                    if (errData.errors) {
                        const errorList = Object.values(errData.errors).flat().join(' ');
                        if (errorList) errorMsg = errorList;
                    }
                    throw new Error(errorMsg);
                }
            } catch (err) {
                console.error('WebAuthn Error:', err);
                showStatus(err.message || 'Biometric authentication was cancelled or could not be completed.', false);
                registerBtn.disabled = false;
                registerBtn.innerHTML = '<i data-lucide="plus-circle" style="width:18px;height:18px;"></i> Try Again';
                if (window.lucide) lucide.createIcons();
            }
        });
    }
});
</script>
@endsection
