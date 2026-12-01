@auth
@php
    $vapidPublicKey = config('webpush.vapid.public_key');
    $hasServerSubscription = auth()->user()->pushSubscriptions()->exists();
@endphp
<div class="cca-settings-card cca-pwa-push-card" id="cca-pwa-push-widget" data-vapid-key="{{ $vapidPublicKey }}" data-has-server-sub="{{ $hasServerSubscription ? '1' : '0' }}">
    <div class="cca-card-header" style="padding: 22px 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap;">
        <div class="cca-card-title-group" style="display: flex; align-items: center; gap: 16px;">
            <div class="cca-card-icon" style="width: 46px; height: 46px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="bell-ring" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <h3 class="cca-card-title" style="margin: 0 0 4px 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Phone Push Notifications (e-CCA App)</h3>
                <p class="cca-card-desc" style="margin: 0; font-size: 0.82rem; color: #64748b;">Receive instant alerts for tuition payments, billing notices, school bulletins, and teacher-parent chat directly on your phone.</p>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span id="cca-push-status-badge" style="font-size: 0.72rem; font-weight: 700; padding: 4px 12px; border-radius: 999px; background: #fef3c7; color: #b45309; text-transform: uppercase; letter-spacing: 0.03em;">
                Checking...
            </span>
        </div>
    </div>

    <div class="cca-card-body" style="padding: 22px 28px; display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <p id="cca-push-status-text" style="margin: 0; font-size: 0.84rem; color: #475569; flex: 1; min-width: 260px; line-height: 1.5;">
                Click "Enable notifications" to receive tuition, announcement, and chat alerts on your phone.
            </p>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                {{-- Install App Helper Button (Visible whenever not running in standalone PWA mode) --}}
                <button type="button" id="cca-pwa-install-btn" style="display: inline-flex; align-items: center; gap: 8px; background: #f8fafc; color: #07095a; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 16px; font-size: 0.82rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;">
                    <i data-lucide="download" style="width: 15px; height: 15px;"></i>
                    <span>Install app</span>
                </button>

                {{-- Enable Notifications Button --}}
                <button type="button" id="cca-push-enable-btn" style="display: inline-flex; align-items: center; gap: 8px; background: #07095a; color: #ffffff; border: none; border-radius: 10px; padding: 9px 18px; font-size: 0.82rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                    <i data-lucide="bell" style="width: 15px; height: 15px;"></i>
                    <span>Enable notifications</span>
                </button>

                {{-- Disable Notifications Button --}}
                <button type="button" id="cca-push-disable-btn" style="display: none; align-items: center; gap: 8px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 10px; padding: 9px 16px; font-size: 0.82rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;">
                    <i data-lucide="bell-off" style="width: 15px; height: 15px;"></i>
                    <span>Disable notifications</span>
                </button>
            </div>
        </div>

        {{-- Universal Installation Guidance Card (Dynamically shown on click if native prompt is unavailable) --}}
        <div id="cca-install-guide-card" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 12px 16px; font-size: 0.8rem; color: #1e40af; align-items: flex-start; gap: 12px;">
            <i data-lucide="info" style="width: 18px; height: 18px; flex-shrink: 0; color: #3b82f6; margin-top: 1px;"></i>
            <div style="flex: 1;">
                <div id="cca-install-guide-text" style="line-height: 1.45;"></div>
            </div>
            <button type="button" id="cca-install-guide-close" style="background: none; border: none; color: #60a5fa; cursor: pointer; font-size: 1.1rem; line-height: 1; padding: 0 4px;" title="Dismiss">&times;</button>
        </div>

        {{-- iPhone / iPad (iOS 16.4+) Home Screen Installation Helper Banner --}}
        <div id="cca-ios-install-banner" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 12px 16px; font-size: 0.8rem; color: #92400e; align-items: center; gap: 10px;">
            <i data-lucide="smartphone" style="width: 18px; height: 18px; flex-shrink: 0; color: #d97706;"></i>
            <span>
                <strong>iPhone / iPad Setup:</strong> Tap <strong>Share</strong> (square with arrow), then <strong>Add to Home Screen</strong>, then open the app from your home screen to enable notifications.
            </span>
        </div>
    </div>
</div>

<script>
// Capture beforeinstallprompt globally at earliest script evaluation
if (!window.__CCA_GLOBAL_PWA_CAPTURED__) {
    window.__CCA_GLOBAL_PWA_CAPTURED__ = true;
    window.__CCA_DEFERRED_INSTALL_PROMPT__ = null;

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.__CCA_DEFERRED_INSTALL_PROMPT__ = e;
        const btn = document.getElementById('cca-pwa-install-btn');
        if (btn) {
            btn.style.display = 'inline-flex';
        }
    });

    window.addEventListener('appinstalled', function () {
        window.__CCA_DEFERRED_INSTALL_PROMPT__ = null;
        const btn = document.getElementById('cca-pwa-install-btn');
        if (btn) {
            btn.style.display = 'none';
        }
    });
}

(function () {
    if (window.__CCA_PWA_PUSH_INIT__) return;
    window.__CCA_PWA_PUSH_INIT__ = true;

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding)
            .replace(/-/g, '+')
            .replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function isIosDevice() {
        const ua = window.navigator.userAgent || '';
        const isIPhoneIPad = /iPad|iPhone|iPod/.test(ua);
        const isIPadOS = (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        return isIPhoneIPad || isIPadOS;
    }

    function isStandaloneMode() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const widget = document.getElementById('cca-pwa-push-widget');
        if (!widget) return;

        const vapidPublicKey = widget.getAttribute('data-vapid-key') || '';
        const statusBadge = document.getElementById('cca-push-status-badge');
        const statusText = document.getElementById('cca-push-status-text');
        const enableBtn = document.getElementById('cca-push-enable-btn');
        const disableBtn = document.getElementById('cca-push-disable-btn');
        const installBtn = document.getElementById('cca-pwa-install-btn');
        const iosBanner = document.getElementById('cca-ios-install-banner');
        const guideCard = document.getElementById('cca-install-guide-card');
        const guideText = document.getElementById('cca-install-guide-text');
        const guideClose = document.getElementById('cca-install-guide-close');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let swRegistration = null;

        if (guideClose && guideCard) {
            guideClose.addEventListener('click', function () {
                guideCard.style.display = 'none';
            });
        }

        // 1. Standalone check: If running in standalone mode, app is ALREADY installed
        if (isStandaloneMode()) {
            if (installBtn) installBtn.style.display = 'none';
            if (iosBanner) iosBanner.style.display = 'none';
        } else {
            // Not standalone: Ensure install button is visible
            if (installBtn) installBtn.style.display = 'inline-flex';

            // Show iOS helper banner if on iPhone/iPad
            if (isIosDevice() && iosBanner) {
                iosBanner.style.display = 'flex';
            }
        }

        // 2. Install App Click Handler
        if (installBtn) {
            installBtn.addEventListener('click', async function () {
                const promptEvent = window.__CCA_DEFERRED_INSTALL_PROMPT__;

                if (promptEvent) {
                    promptEvent.prompt();
                    const choice = await promptEvent.userChoice;
                    if (choice.outcome === 'accepted') {
                        installBtn.style.display = 'none';
                        if (guideCard) guideCard.style.display = 'none';
                    }
                    window.__CCA_DEFERRED_INSTALL_PROMPT__ = null;
                } else if (isIosDevice()) {
                    if (iosBanner) {
                        iosBanner.style.display = 'flex';
                        iosBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } else {
                    // Android / Desktop manual guidance
                    if (guideCard && guideText) {
                        const isAndroid = /Android/i.test(navigator.userAgent);
                        if (isAndroid) {
                            guideText.innerHTML = '<strong>How to install on Android:</strong> Tap the Chrome menu button (<strong>&#8942;</strong> three dots in top-right), then tap <strong>&ldquo;Install app&rdquo;</strong> or <strong>&ldquo;Add to Home screen&rdquo;</strong>.';
                        } else {
                            guideText.innerHTML = '<strong>How to install on Computer:</strong> Look at your browser address bar on the right side and click the <strong>Install</strong> icon (computer/plus icon), or open the browser menu (<strong>&#8942;</strong>) &rarr; <em>&ldquo;Install e-CCA&rdquo;</em>.';
                        }
                        guideCard.style.display = 'flex';
                        if (window.lucide) window.lucide.createIcons();
                    }
                }
            });
        }

        function setUiState(state, message) {
            if (!statusBadge) return;

            if (state === 'enabled') {
                statusBadge.textContent = 'Enabled';
                statusBadge.style.background = '#dcfce7';
                statusBadge.style.color = '#15803d';
                if (enableBtn) enableBtn.style.display = 'none';
                if (disableBtn) disableBtn.style.display = 'inline-flex';
            } else if (state === 'blocked') {
                statusBadge.textContent = 'Blocked';
                statusBadge.style.background = '#fee2e2';
                statusBadge.style.color = '#b91c1c';
                if (enableBtn) {
                    enableBtn.style.display = 'inline-flex';
                    enableBtn.disabled = true;
                    enableBtn.style.opacity = '0.6';
                }
                if (disableBtn) disableBtn.style.display = 'none';
            } else if (state === 'unsupported') {
                statusBadge.textContent = 'Not supported';
                statusBadge.style.background = '#f1f5f9';
                statusBadge.style.color = '#64748b';
                if (enableBtn) enableBtn.style.display = 'none';
                if (disableBtn) disableBtn.style.display = 'none';
            } else {
                statusBadge.textContent = 'Not enabled';
                statusBadge.style.background = '#fef3c7';
                statusBadge.style.color = '#b45309';
                if (enableBtn) {
                    enableBtn.style.display = 'inline-flex';
                    enableBtn.disabled = false;
                    enableBtn.style.opacity = '1';
                }
                if (disableBtn) disableBtn.style.display = 'none';
            }

            if (message && statusText) {
                statusText.textContent = message;
            }
        }

        // 3. Check browser support for Service Worker & Push API
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            if (isIosDevice() && !isStandaloneMode()) {
                setUiState('unsupported', 'Install e-CCA to your iPhone/iPad Home Screen first to unlock push notifications.');
            } else {
                setUiState('unsupported', 'Push notifications are not supported by this browser.');
            }
            return;
        }

        // 4. Register Service Worker & inspect current subscription
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .then(function (registration) {
                swRegistration = registration;
                if (Notification.permission === 'denied') {
                    setUiState('blocked', 'Notifications are blocked in your browser settings. Allow notifications for this site to receive alerts.');
                    return null;
                }
                return registration.pushManager.getSubscription();
            })
            .then(function (subscription) {
                if (!swRegistration || Notification.permission === 'denied') return;

                if (subscription) {
                    setUiState('enabled', 'Phone push notifications are active on this device.');
                    sendSubscriptionToServer(subscription).catch(function () {});
                } else {
                    setUiState('disabled', 'Click "Enable notifications" to receive tuition, announcement, and chat alerts on your phone.');
                }
            })
            .catch(function () {
                setUiState('unsupported', 'Service Worker could not be initialized on this connection (HTTPS or localhost required).');
            });

        async function sendSubscriptionToServer(subscription) {
            const subJson = subscription.toJSON ? subscription.toJSON() : subscription;
            const encoding = (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings.length > 0)
                ? PushManager.supportedContentEncodings[0]
                : 'aesgcm';

            const response = await fetch('{{ route("push.subscriptions.store", [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    endpoint: subJson.endpoint,
                    keys: subJson.keys || {},
                    contentEncoding: encoding
                })
            });

            if (!response.ok) {
                throw new Error('Failed to store push subscription on server.');
            }
            return response.json();
        }

        // 5. Request Permission & Subscribe ONLY on button click
        if (enableBtn) {
            enableBtn.addEventListener('click', async function () {
                if (!vapidPublicKey) {
                    setUiState('unsupported', 'Push server key (VAPID) is not configured yet.');
                    return;
                }

                enableBtn.disabled = true;
                try {
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        setUiState('blocked', 'Notification permission was denied. Please enable notifications in your browser settings.');
                        return;
                    }

                    const reg = swRegistration || await navigator.serviceWorker.ready;
                    const subscription = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                    });

                    await sendSubscriptionToServer(subscription);
                    setUiState('enabled', 'Phone push notifications are now enabled for this device.');
                } catch (err) {
                    setUiState('disabled', 'Could not enable push notifications. Please try again.');
                } finally {
                    enableBtn.disabled = false;
                }
            });
        }

        // 6. Disable Notifications & Remove Subscription
        if (disableBtn) {
            disableBtn.addEventListener('click', async function () {
                disableBtn.disabled = true;
                try {
                    const reg = swRegistration || await navigator.serviceWorker.ready;
                    const subscription = await reg.pushManager.getSubscription();

                    if (subscription) {
                        const endpoint = subscription.endpoint;
                        await subscription.unsubscribe();

                        await fetch('{{ route("push.subscriptions.destroy", [], false) }}', {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({ endpoint: endpoint })
                        });
                    }

                    setUiState('disabled', 'Phone push notifications have been disabled on this device.');
                } catch (err) {
                    setUiState('disabled', 'Subscription removed locally.');
                } finally {
                    disableBtn.disabled = false;
                }
            });
        }
    });
})();
</script>
@endauth
