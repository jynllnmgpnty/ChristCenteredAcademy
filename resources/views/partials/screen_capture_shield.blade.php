{{-- Screen Capture Shield Engine --}}
{{-- Multi-Layered Client-Side Privacy Protection Compliant with R.A. 10173 --}}
@php
    $viewer = auth()->user();
    $viewerRole = strtoupper($viewer->role ?? 'USER');
    $viewerName = $viewer ? ($viewer->first_name . ' ' . $viewer->last_name) : 'Authorized Viewer';
    $viewerId = $viewer->id ?? 0;
    $studentName = $student->full_name ?? 'Student';
    $studentIdNum = $student->student_number ?? ($student->lrn ?? 'N/A');
    $clientIp = request()->ip() ?: '127.0.0.1';
    $timestamp = now()->format('Y-m-d H:i');
    
    // Cryptographic Session Token (HMAC-SHA256 signature)
    $rawPayload = "{$viewerId}|{$student->id}|" . now()->toDateString() . "|{$clientIp}";
    $appKey = config('app.key') ?: 'cca_secret_shield_salt';
    $sessionToken = strtoupper(substr(hash_hmac('sha256', $rawPayload, $appKey), 0, 12));
@endphp

{{-- 1. Anti-Capture Shield Styling --}}
<style>
    /* Prevent selection and context dragging */
    .grade-card-shield-wrapper {
        position: relative;
        overflow: hidden;
        border-radius: 16px;
        transition: filter 0.25s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease;
    }

    .grade-card-shield-wrapper * {
        -webkit-user-select: none !important;
        -moz-user-select: none !important;
        -ms-user-select: none !important;
        user-select: none !important;
        -webkit-touch-callout: none !important;
    }

    /* Screen Capture Obscuration / Snipping Tool Defeater Curtain */
    .screen-capture-curtain {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(7, 9, 90, 0.94);
        backdrop-filter: blur(28px);
        -webkit-backdrop-filter: blur(28px);
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
        text-align: center;
        color: #ffffff;
        border-radius: 16px;
        animation: curtainFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes curtainFadeIn {
        from { opacity: 0; transform: scale(0.98); }
        to { opacity: 1; transform: scale(1); }
    }

    .curtain-content {
        max-width: 520px;
        margin: auto;
    }

    .curtain-icon-pulse {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: rgba(220, 38, 38, 0.2);
        border: 2px solid #ef4444;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 18px;
        box-shadow: 0 0 30px rgba(239, 68, 68, 0.4);
        animation: pulseIcon 1.8s infinite;
    }

    @keyframes pulseIcon {
        0%, 100% { transform: scale(1); box-shadow: 0 0 20px rgba(239, 68, 68, 0.3); }
        50% { transform: scale(1.06); box-shadow: 0 0 35px rgba(239, 68, 68, 0.6); }
    }

    .curtain-title {
        font-size: 1.35rem;
        font-weight: 900;
        color: #ffde1b;
        letter-spacing: -0.01em;
        margin: 0 0 8px 0;
        font-family: var(--font-heading, sans-serif);
    }

    .curtain-sub {
        font-size: 0.92rem;
        line-height: 1.55;
        color: #e2e8f0;
        margin: 0 0 16px 0;
    }

    .curtain-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 800;
        color: #fca5a5;
        margin-bottom: 16px;
    }

    .curtain-hint {
        font-size: 0.8rem;
        color: #94a3b8;
        margin: 0;
        font-weight: 600;
    }

    /* When shield is triggered, blur and suppress the content underneath */
    .shield-obscured .report-card-print-container {
        filter: blur(35px) grayscale(100%);
        -webkit-filter: blur(35px) grayscale(100%);
        opacity: 0.08 !important;
        pointer-events: none !important;
    }

    /* Print media suppression */
    @media print {
        .grade-card-shield-wrapper,
        .screen-capture-curtain {
            display: none !important;
        }
    }
</style>

{{-- 2. Screen Capture / Focus-Loss Privacy Curtain --}}
<div id="screen-capture-curtain" class="no-print screen-capture-curtain" aria-live="assertive" role="alert">
    <div class="curtain-content">
        <div class="curtain-icon-pulse">
            <i data-lucide="shield-alert" style="width: 40px; height: 40px; color: #ffde1b;"></i>
        </div>
        <h3 class="curtain-title">SCREEN CAPTURE SHIELD ACTIVE</h3>
        <p class="curtain-sub">
            Viewing is paused because this window lost focus or screen capture / recording software was activated.
        </p>
        <div class="curtain-badge">
            <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
            Protected under Republic Act No. 10173 &bull; Token: {{ $sessionToken }}
        </div>
        <p class="curtain-hint">
            Click anywhere inside this browser tab to resume authorized viewing.
        </p>
    </div>
</div>

{{-- 3. Dynamic Client-Side Defense & Clipboard Scrambler Engine --}}
<script>
(function() {
    'use strict';

    var container = document.getElementById('grade-card-shield-container');
    var curtain = document.getElementById('screen-capture-curtain');
    var isShieldActive = false;
    var blurTimeout = null;

    // Legal notice poisoned into clipboard upon screenshot attempts
    var clipboardPoisonText = "CONFIDENTIAL CCA STUDENT RECORD\n"
        + "Warning: Screenshots, copying, and distribution of this academic progress report card are strictly prohibited under Republic Act No. 10173 (Data Privacy Act of 2012).\n"
        + "Student: {{ addslashes($studentName) }} ({{ addslashes($studentIdNum) }})\n"
        + "Viewer: {{ addslashes($viewerRole) }} {{ addslashes($viewerName) }} (ID #{{ $viewerId }})\n"
        + "Session Token: {{ $sessionToken }} | Timestamp: {{ $timestamp }}\n"
        + "Unauthorized posting on social media is subject to administrative and legal sanctions.";

    function showSecurityCurtain() {
        if (!container || !curtain) return;
        isShieldActive = true;
        curtain.style.display = 'flex';
        container.classList.add('shield-obscured');
        if (window.lucide) { lucide.createIcons(); }
    }

    function hideSecurityCurtain() {
        if (!container || !curtain) return;
        isShieldActive = false;
        curtain.style.display = 'none';
        container.classList.remove('shield-obscured');
    }

    function triggerScreenshotDefense() {
        showSecurityCurtain();

        // Poison clipboard so clipboard paste contains the legal warning rather than pixels or text
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(clipboardPoisonText);
            }
        } catch (err) {}

        // Trigger floating toast warning
        var toast = document.getElementById('privacy-toast-alert');
        if (toast) {
            toast.style.display = 'block';
            if (window.lucide) { lucide.createIcons(); }
            clearTimeout(window.__privacyToastTimeout);
            window.__privacyToastTimeout = setTimeout(function() {
                toast.style.display = 'none';
            }, 6500);
        }
    }

    /* ─── 1. Focus-Loss / Snipping Tool Detection ─── */
    window.addEventListener('blur', function() {
        // Snipping Tool (Win+Shift+S), Grab, or app-switch immediately steals window focus
        clearTimeout(blurTimeout);
        blurTimeout = setTimeout(function() {
            // Verify if window actually lost focus
            if (!document.hasFocus() || document.visibilityState === 'hidden') {
                showSecurityCurtain();
            }
        }, 65);
    });

    window.addEventListener('focus', function() {
        clearTimeout(blurTimeout);
        hideSecurityCurtain();
    });

    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            showSecurityCurtain();
        } else if (document.visibilityState === 'visible' && document.hasFocus()) {
            hideSecurityCurtain();
        }
    });

    // Clicking curtain unlocks once tab is active again
    if (curtain) {
        curtain.addEventListener('click', function() {
            window.focus();
            hideSecurityCurtain();
        });
    }

    /* ─── 2. Keyboard Screenshot Shortcut Traps ─── */
    window.addEventListener('keyup', function(e) {
        // PrintScreen key (standard code 44 or key name)
        if (e.key === 'PrintScreen' || e.keyCode === 44) {
            triggerScreenshotDefense();
        }
    });

    window.addEventListener('keydown', function(e) {
        var isCtrlOrCmd = e.ctrlKey || e.metaKey;

        // Windows: Win+Shift+S / Snipping Tool
        // Mac: Cmd+Shift+3, Cmd+Shift+4, Cmd+Shift+5
        if (isCtrlOrCmd && e.shiftKey && (e.key === 's' || e.key === 'S' || e.key === '3' || e.key === '4' || e.key === '5' || e.keyCode === 83)) {
            triggerScreenshotDefense();
        }

        // Print dialog block (Ctrl+P / Cmd+P)
        if (isCtrlOrCmd && (e.key === 'p' || e.key === 'P' || e.keyCode === 80)) {
            e.preventDefault();
            triggerScreenshotDefense();
            return false;
        }

        // Copy block (Ctrl+C / Cmd+C inside grade card)
        if (isCtrlOrCmd && (e.key === 'c' || e.key === 'C' || e.keyCode === 67)) {
            var active = document.activeElement;
            var isInput = active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA');
            if (!isInput) {
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(clipboardPoisonText);
                    }
                } catch (err) {}
            }
        }
    });

    /* ─── 3. Right-Click Context Menu & Drag Shield ─── */
    if (container) {
        container.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            triggerScreenshotDefense();
            return false;
        });

        container.addEventListener('dragstart', function(e) {
            e.preventDefault();
            return false;
        });
    }

    /* ─── 4. Copy Event Poisoning ─── */
    document.addEventListener('copy', function(e) {
        if (!container) return;
        var sel = window.getSelection();
        if (sel && sel.toString().length > 0) {
            if (e.clipboardData) {
                e.clipboardData.setData('text/plain', clipboardPoisonText);
                e.preventDefault();
            }
        }
    });
})();
</script>
