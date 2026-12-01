{{-- ═══════════════════════════════════════════════════════════════════
     CCA PORTAL CLIENT-SIDE INACTIVITY TIMEOUT & COUNTDOWN MODAL
     - Warning triggered after 5 minutes (300,000 ms) of total inactivity
     - 60-second interactive countdown modal before auto-redirect to /logout
     - Multi-tab synchronized via localStorage
     - Supports session keep-alive ping on "Stay Logged In"
     ═══════════════════════════════════════════════════════════════════ --}}
@auth
<div id="ccaInactivityOverlay" class="cca-inactivity-overlay" style="display: none;" role="alertdialog" aria-modal="true" aria-labelledby="ccaInactivityTitle" aria-describedby="ccaInactivityDesc">
    <div class="cca-inactivity-card">
        {{-- Visual Icon / Status Ring --}}
        <div class="cca-inactivity-icon-wrap">
            <div class="cca-inactivity-icon-pulse"></div>
            <div class="cca-inactivity-icon-inner">
                <i data-lucide="clock-alert" style="width: 32px; height: 32px;"></i>
            </div>
        </div>

        {{-- Content --}}
        <h3 id="ccaInactivityTitle" class="cca-inactivity-title">Session Inactivity Warning</h3>
        <p id="ccaInactivityDesc" class="cca-inactivity-subtitle">
            You have been inactive for <strong>5 minutes</strong>. For your privacy and account security, your session will automatically terminate in:
        </p>

        {{-- Countdown Box --}}
        <div class="cca-inactivity-countdown-box">
            <div class="cca-inactivity-countdown-digits" id="ccaInactivityDigits">00:60</div>
            <div class="cca-inactivity-progress-track">
                <div class="cca-inactivity-progress-bar" id="ccaInactivityProgress" style="width: 100%;"></div>
            </div>
            <span class="cca-inactivity-caption">Click below to continue working without interruption.</span>
        </div>

        {{-- Actions --}}
        <div class="cca-inactivity-actions">
            <button type="button" id="ccaStayActiveBtn" class="cca-inactivity-btn primary">
                <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
                <span>Stay Logged In</span>
            </button>
            <button type="button" id="ccaLogoutNowBtn" class="cca-inactivity-btn secondary">
                <i data-lucide="log-out" style="width: 16px; height: 16px;"></i>
                <span>Log Out Now</span>
            </button>
        </div>
    </div>
</div>

<style>
    /* Inactivity Overlay Container */
    .cca-inactivity-overlay {
        position: fixed;
        inset: 0;
        z-index: 999999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(7, 9, 90, 0.78);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        animation: ccaFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* Modal Card */
    .cca-inactivity-card {
        width: 100%;
        max-width: 440px;
        background: #ffffff;
        border-radius: 24px;
        padding: 32px 28px 28px 28px;
        box-shadow: 0 30px 60px -12px rgba(7, 9, 90, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.2);
        text-align: center;
        border-top: 5px solid #ffde1b;
        position: relative;
        transform: scale(0.96);
        animation: ccaScaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* Pulse Icon Badge */
    .cca-inactivity-icon-wrap {
        position: relative;
        width: 76px;
        height: 76px;
        margin: 0 auto 18px auto;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .cca-inactivity-icon-pulse {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        background: rgba(220, 38, 38, 0.2);
        animation: ccaPulseRing 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    .cca-inactivity-icon-inner {
        position: relative;
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        border: 2px solid #ef4444;
        color: #b91c1c;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.25);
    }

    /* Title & Text */
    .cca-inactivity-title {
        font-family: 'Montserrat', sans-serif;
        font-size: 1.35rem;
        font-weight: 800;
        color: #07095a;
        margin: 0 0 8px 0;
        letter-spacing: -0.01em;
    }
    .cca-inactivity-subtitle {
        font-family: 'Open Sans', sans-serif;
        font-size: 0.88rem;
        line-height: 1.5;
        color: #64748b;
        margin: 0 0 20px 0;
    }
    .cca-inactivity-subtitle strong {
        color: #0f172a;
    }

    /* Countdown Display Box */
    .cca-inactivity-countdown-box {
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 20px;
        margin-bottom: 24px;
    }
    .cca-inactivity-countdown-digits {
        font-family: 'Montserrat', monospace, sans-serif;
        font-size: 2.2rem;
        font-weight: 800;
        color: #b91c1c;
        letter-spacing: 0.05em;
        line-height: 1.1;
        margin-bottom: 10px;
    }
    .cca-inactivity-countdown-digits.warning {
        animation: ccaBlinkDigits 1s ease infinite;
        color: #dc2626;
    }

    /* Linear Progress Bar */
    .cca-inactivity-progress-track {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-bottom: 8px;
    }
    .cca-inactivity-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #ffde1b 0%, #ef4444 100%);
        border-radius: 999px;
        transition: width 1s linear;
    }
    .cca-inactivity-caption {
        font-size: 0.74rem;
        font-weight: 600;
        color: #94a3b8;
    }

    /* Action Buttons */
    .cca-inactivity-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .cca-inactivity-btn {
        width: 100%;
        padding: 14px 20px;
        border-radius: 12px;
        font-size: 0.92rem;
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        border: none;
        outline: none;
        text-decoration: none;
    }
    .cca-inactivity-btn.primary {
        background: #07095a;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.35);
    }
    .cca-inactivity-btn.primary:hover {
        background: #030443;
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.45);
        color: #ffde1b;
    }
    .cca-inactivity-btn.primary:active {
        transform: translateY(0);
    }
    .cca-inactivity-btn.secondary {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .cca-inactivity-btn.secondary:hover {
        background: #fee2e2;
        color: #b91c1c;
        border-color: #fca5a5;
    }

    @keyframes ccaFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes ccaScaleUp {
        from { transform: scale(0.92); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    @keyframes ccaPulseRing {
        0% { transform: scale(0.95); opacity: 0.8; }
        50% { transform: scale(1.15); opacity: 0.2; }
        100% { transform: scale(0.95); opacity: 0.8; }
    }
    @keyframes ccaBlinkDigits {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.4; }
    }

    @media (max-width: 480px) {
        .cca-inactivity-card {
            padding: 24px 20px 20px 20px;
            border-radius: 20px;
        }
        .cca-inactivity-title {
            font-size: 1.2rem;
        }
        .cca-inactivity-countdown-digits {
            font-size: 1.9rem;
        }
    }
</style>

<script>
(function() {
    // ═══════════════════════════════════════════════════════════════
    // CONFIGURATION CONSTANTS
    // ═══════════════════════════════════════════════════════════════
    const INACTIVITY_THRESHOLD_MS = 5 * 60 * 1000; // 5 minutes of inactivity before warning
    const COUNTDOWN_SECONDS = 60;                  // 60-second warning countdown window
    const STORAGE_KEY_LAST_ACTIVE = 'cca_portal_last_active_ts';
    const STORAGE_KEY_LOGGED_OUT  = 'cca_portal_session_timed_out';

    const overlay = document.getElementById('ccaInactivityOverlay');
    const digitsEl = document.getElementById('ccaInactivityDigits');
    const progressBar = document.getElementById('ccaInactivityProgress');
    const stayActiveBtn = document.getElementById('ccaStayActiveBtn');
    const logoutNowBtn = document.getElementById('ccaLogoutNowBtn');

    if (!overlay || !digitsEl || !progressBar || !stayActiveBtn || !logoutNowBtn) return;

    let isWarningModalOpen = false;
    let countdownIntervalId = null;
    let checkIntervalId = null;
    let throttleTimer = null;
    let lastActivityTimestamp = Date.now();

    // Initialize or load cross-tab synchronized activity timestamp
    const getStoredActivity = () => {
        const stored = parseInt(localStorage.getItem(STORAGE_KEY_LAST_ACTIVE) || '0', 10);
        return isNaN(stored) || stored <= 0 ? lastActivityTimestamp : stored;
    };

    const updateActivityTimestamp = (force = false) => {
        // While the warning popup is active, random mouse movements do NOT dismiss it;
        // The user must explicitly click "Stay Logged In" to confirm presence.
        if (isWarningModalOpen && !force) return;

        const now = Date.now();
        lastActivityTimestamp = now;

        if (force || !throttleTimer) {
            localStorage.setItem(STORAGE_KEY_LAST_ACTIVE, now.toString());
            if (!force) {
                throttleTimer = setTimeout(() => {
                    throttleTimer = null;
                }, 3000); // Throttle writes to at most once per 3 seconds
            }
        }
    };

    // Initialize on page load
    updateActivityTimestamp(true);

    // ═══════════════════════════════════════════════════════════════
    // USER ACTIVITY EVENT LISTENERS
    // ═══════════════════════════════════════════════════════════════
    const activityEvents = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'click'];
    activityEvents.forEach(evtName => {
        window.addEventListener(evtName, () => updateActivityTimestamp(false), { passive: true });
    });

    // ═══════════════════════════════════════════════════════════════
    // MULTI-TAB SYNCHRONIZATION
    // ═══════════════════════════════════════════════════════════════
    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY_LAST_ACTIVE) {
            const remoteTs = parseInt(e.newValue || '0', 10);
            if (remoteTs > lastActivityTimestamp) {
                lastActivityTimestamp = remoteTs;
                if (isWarningModalOpen) {
                    dismissWarningModal();
                }
            }
        } else if (e.key === STORAGE_KEY_LOGGED_OUT) {
            // Another tab confirmed logout/timeout; redirect immediately
            performLogout();
        }
    });

    // ═══════════════════════════════════════════════════════════════
    // WARNING MODAL DISPLAY & COUNTDOWN
    // ═══════════════════════════════════════════════════════════════
    function showWarningModal(initialSecondsRemaining = COUNTDOWN_SECONDS) {
        if (isWarningModalOpen) return;
        isWarningModalOpen = true;

        overlay.style.display = 'flex';
        stayActiveBtn.focus();

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        let secondsLeft = initialSecondsRemaining;
        renderCountdown(secondsLeft);

        if (countdownIntervalId) clearInterval(countdownIntervalId);

        countdownIntervalId = setInterval(() => {
            secondsLeft--;

            if (secondsLeft <= 0) {
                clearInterval(countdownIntervalId);
                countdownIntervalId = null;
                renderCountdown(0);
                performLogout();
                return;
            }

            renderCountdown(secondsLeft);
        }, 1000);
    }

    function renderCountdown(seconds) {
        const sec = Math.max(0, Math.floor(seconds));
        const formatted = '00:' + (sec < 10 ? '0' : '') + sec;
        digitsEl.textContent = formatted;

        if (sec <= 15) {
            digitsEl.classList.add('warning');
        } else {
            digitsEl.classList.remove('warning');
        }

        const pct = Math.max(0, Math.min(100, (sec / COUNTDOWN_SECONDS) * 100));
        progressBar.style.width = pct + '%';
    }

    function dismissWarningModal() {
        if (!isWarningModalOpen) return;
        isWarningModalOpen = false;

        if (countdownIntervalId) {
            clearInterval(countdownIntervalId);
            countdownIntervalId = null;
        }

        overlay.style.display = 'none';
        digitsEl.classList.remove('warning');
        progressBar.style.width = '100%';
    }

    // ═══════════════════════════════════════════════════════════════
    // SESSION KEEP-ALIVE (STAY LOGGED IN)
    // ═══════════════════════════════════════════════════════════════
    function extendSession() {
        dismissWarningModal();
        updateActivityTimestamp(true);

        // Ping backend to touch server session activity
        fetch("{{ route('session.keepalive') }}", {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
        .then(res => res.json())
        .then(() => {
            if (window.Toast && typeof window.Toast.success === 'function') {
                window.Toast.success({
                    title: 'Session Active',
                    message: 'Your session has been securely refreshed.'
                });
            }
        })
        .catch(err => {
            console.warn('Keepalive ping error (harmless if offline):', err);
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // TERMINATION / LOGOUT
    // ═══════════════════════════════════════════════════════════════
    function performLogout() {
        localStorage.setItem(STORAGE_KEY_LOGGED_OUT, Date.now().toString());

        // Redirect to logout route with timeout reason query
        window.location.href = "{{ route('logout') }}?reason=timeout";
    }

    // ═══════════════════════════════════════════════════════════════
    // PERIODIC INACTIVITY CHECK (RUNS EVERY SECOND)
    // ═══════════════════════════════════════════════════════════════
    checkIntervalId = setInterval(() => {
        if (isWarningModalOpen) return;

        const now = Date.now();
        const storedTs = getStoredActivity();
        const effectiveLastActive = Math.max(lastActivityTimestamp, storedTs);
        const elapsed = now - effectiveLastActive;

        if (elapsed >= INACTIVITY_THRESHOLD_MS) {
            const overdueSeconds = Math.floor((elapsed - INACTIVITY_THRESHOLD_MS) / 1000);
            const remainingCountdown = Math.max(1, COUNTDOWN_SECONDS - overdueSeconds);

            if (remainingCountdown <= 1) {
                performLogout();
            } else {
                showWarningModal(remainingCountdown);
            }
        }
    }, 1000);

    // Button Click Handlers
    stayActiveBtn.addEventListener('click', extendSession);
    logoutNowBtn.addEventListener('click', () => {
        window.location.href = "{{ route('logout') }}";
    });

    // ═══════════════════════════════════════════════════════════════
    // DEVELOPER / TESTING HOOK (Exposed for immediate verification)
    // ═══════════════════════════════════════════════════════════════
    window.__triggerInactivityWarningTest = function(customSeconds = 60) {
        console.log('[CCA Inactivity Guard] Testing warning modal with ' + customSeconds + 's countdown.');
        showWarningModal(customSeconds);
    };
})();
</script>
@endauth
