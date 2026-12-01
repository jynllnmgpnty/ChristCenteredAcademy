<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-Factor Authentication - Christ-Centered Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap">

    <style>
        :root {
            --portal-navy: #07095a;
            --portal-navy-dark: #030443;
            --portal-gold: #ffde1b;
            --portal-paper: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Open Sans', system-ui, sans-serif;
            background: linear-gradient(135deg, #07095a 0%, #0d1b54 60%, #030443 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #1e293b;
        }

        .auth-card {
            background: #ffffff;
            width: 100%;
            max-width: 460px;
            border-radius: 24px;
            padding: 38px 32px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.28);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #ffde1b 0%, #d4a843 100%);
        }

        .logo-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 18px auto;
            border-radius: 20px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 14px rgba(7, 9, 90, 0.1);
        }

        .logo-wrap img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .auth-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 1.35rem;
            color: #07095a;
            margin-bottom: 8px;
        }

        .auth-subtitle {
            font-size: 0.88rem;
            color: #64748b;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .info-notice {
            background: #f0f7ff;
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 20px;
            font-size: 0.82rem;
            color: #1e40af;
            text-align: left;
            line-height: 1.45;
        }

        .info-notice strong {
            display: block;
            margin-bottom: 4px;
            color: #1e3a8a;
        }

        .biometric-prompt-box {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 18px;
            padding: 24px 20px;
            margin-bottom: 22px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .bio-icon-circle {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: #e0e7ff;
            color: #4338ca;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            animation: pulse-ring 2.2s infinite ease-in-out;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(67, 56, 202, 0.35); }
            50% { transform: scale(1.04); box-shadow: 0 0 0 12px rgba(67, 56, 202, 0); }
            100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(67, 56, 202, 0); }
        }

        .prompt-text {
            font-size: 0.94rem;
            font-weight: 700;
            color: #1e293b;
        }

        .prompt-subtext {
            font-size: 0.78rem;
            color: #64748b;
        }

        .btn-prompt-now {
            width: 100%;
            background: #07095a;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 14px 20px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(7, 9, 90, 0.22);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-prompt-now:hover:not(:disabled) {
            background: #143a91;
            transform: translateY(-1px);
        }

        .btn-prompt-now:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .btn-cancel {
            display: inline-block;
            color: #64748b;
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 600;
            transition: color 0.2s;
        }

        .btn-cancel:hover {
            color: #dc2626;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.82rem;
            margin-bottom: 18px;
            display: none;
            text-align: left;
            line-height: 1.45;
        }

        .alert-box.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            display: block;
        }

        .alert-box.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            display: block;
        }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="logo-wrap">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Lipa">
        </div>

        <h1 class="auth-title">Two-Factor Authentication</h1>
        <p class="auth-subtitle">Verify your identity using your registered device biometric sensor or screen lock PIN.</p>

        <div class="info-notice">
            <strong>ℹ️ How to enter your device PIN or scan:</strong>
            Clicking <b>Verify With This Device</b> triggers your operating system's native prompt (Windows Hello / Touch ID). Enter your Windows PIN or scan your fingerprint directly on that popup dialog.
        </div>

        <div id="error" class="alert-box error" style="display:none;"></div>
        <div id="success" class="alert-box success" style="display:none;">
            ✓ Biometric signature verified! Releasing your portal session...
        </div>

        <div class="biometric-prompt-box">
            <div class="bio-icon-circle">
                👆
            </div>
            <div class="prompt-text">Touch ID / Face ID / Windows Hello</div>
            <div class="prompt-subtext">Scan your biometric sensor or enter your Windows Hello PIN</div>
        </div>

        <button type="button" class="btn-prompt-now" id="triggerScanBtn">
            <span id="btnIcon">🔒</span>
            <span id="btnText">Verify With This Device</span>
        </button>

        <div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn-cancel" style="background:none;border:none;cursor:pointer;">
                    Cancel & Return to Login
                </button>
            </form>
        </div>
    </div>

    <script>
        // Server-provided WebAuthn assertion options (single challenge per page load)
        var rawPublicKey = {!! json_encode($publicKey) !!};
        var cachedOptions = null;
        var isAuthenticating = false;
        var activeAbortController = null;
        var hasAutoStarted = false;

        function showError(msg) {
            var errEl = document.getElementById('error');
            var successEl = document.getElementById('success');
            if (successEl) successEl.style.display = 'none';
            errEl.innerHTML = msg;
            errEl.style.display = 'block';
        }

        function showSuccess(msg) {
            var errEl = document.getElementById('error');
            var successEl = document.getElementById('success');
            if (errEl) errEl.style.display = 'none';
            successEl.innerHTML = msg;
            successEl.style.display = 'block';
        }

        function base64ToBuffer(base64) {
            if (!base64) return new ArrayBuffer(0);
            if (base64 instanceof ArrayBuffer) return base64;
            if (ArrayBuffer.isView(base64)) return base64.buffer;
            var str = String(base64).replace(/-/g, '+').replace(/_/g, '/');
            while (str.length % 4) {
                str += '=';
            }
            var binary = window.atob(str);
            var bytes = new Uint8Array(binary.length);
            for (var i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            return bytes.buffer;
        }

        function bufferToBase64(buffer) {
            if (!buffer) return '';
            var bytes = new Uint8Array(buffer);
            var binary = '';
            for (var i = 0; i < bytes.byteLength; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return window.btoa(binary);
        }

        function bufferToBase64Url(buffer) {
            if (!buffer) return '';
            var bytes = new Uint8Array(buffer);
            var binary = '';
            for (var i = 0; i < bytes.byteLength; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        // Prepare the single WebAuthn challenge options once per page load
        function getPreparedOptions() {
            if (cachedOptions) {
                return cachedOptions;
            }

            var src = rawPublicKey.publicKey ? rawPublicKey.publicKey : rawPublicKey;
            if (!src || !src.challenge) {
                return null;
            }

            var options = Object.assign({}, src);
            try {
                options.challenge = base64ToBuffer(options.challenge);

                if (options.allowCredentials && Array.isArray(options.allowCredentials)) {
                    options.allowCredentials = options.allowCredentials.map(function(cred) {
                        return {
                            id: base64ToBuffer(cred.id),
                            type: cred.type || 'public-key',
                            transports: (cred.transports && cred.transports.length > 0) ? cred.transports : undefined
                        };
                    });
                }
                cachedOptions = options;
                return cachedOptions;
            } catch (e) {
                console.error('Failed to prepare WebAuthn options:', e);
                return null;
            }
        }

        async function triggerBiometricPrompt(optionsFlag) {
            var isInitialAuto = optionsFlag && optionsFlag.isInitialAuto;
            var btn = document.getElementById('triggerScanBtn');
            var btnText = document.getElementById('btnText');
            var btnIcon = document.getElementById('btnIcon');

            // Prevent multiple concurrent challenges
            if (isAuthenticating) {
                return;
            }

            // 1. Check browser WebAuthn support
            if (!window.PublicKeyCredential) {
                if (!isInitialAuto) {
                    showError('Your current browser does not support WebAuthn biometric authentication. Please use a modern browser like Chrome, Edge, or Safari.');
                }
                return;
            }

            // 2. Check secure context
            if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                if (!isInitialAuto) {
                    showError('WebAuthn requires a secure HTTPS connection. Please ensure you are accessing via HTTPS.');
                }
                return;
            }

            // 3. Obtain single challenge options from page load
            var options = getPreparedOptions();
            if (!options) {
                showError('Authentication challenge missing from server. Please <a href="javascript:location.reload()" style="text-decoration:underline;font-weight:bold;">reload the page</a> to request a new session.');
                return;
            }

            if (!options.allowCredentials || options.allowCredentials.length === 0) {
                showError('No biometric devices or passkeys are registered for your account. Please <a href="/login" style="color:#991b1b;font-weight:bold;text-decoration:underline;">return to login</a>.');
                return;
            }

            // Abort any existing in-flight controller
            if (activeAbortController) {
                try { activeAbortController.abort(); } catch (_) {}
            }
            activeAbortController = new AbortController();

            isAuthenticating = true;
            btn.disabled = true;
            btnIcon.innerHTML = '<span class="spinner"></span>';
            btnText.textContent = 'Waiting for Windows Hello / Biometric Scan...';

            try {
                // Pass single challenge with signal to navigator.credentials.get
                var getOptions = Object.assign({}, options);
                getOptions.signal = activeAbortController.signal;

                var assertion = await navigator.credentials.get({
                    publicKey: getOptions
                });

                if (!assertion) {
                    throw new Error('Biometric verification was cancelled or timed out.');
                }

                showSuccess('✓ Biometric signature verified! Releasing your portal session...');
                btnText.textContent = 'Verifying with server...';

                // Encode response payload
                var payload = {
                    id: assertion.id,
                    type: assertion.type,
                    rawId: bufferToBase64(assertion.rawId),
                    response: {
                        authenticatorData: bufferToBase64Url(assertion.response.authenticatorData),
                        clientDataJSON: bufferToBase64Url(assertion.response.clientDataJSON),
                        signature: bufferToBase64(assertion.response.signature),
                        userHandle: assertion.response.userHandle ? bufferToBase64(assertion.response.userHandle) : null
                    }
                };

                // Post assertion to dedicated 2FA verification endpoint
                var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                var res = await fetch("{{ route('webauthn.auth') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                });

                if (res.ok) {
                    var data = await res.json().catch(function() { return {}; });
                    window.location.href = data.callback || '/';
                } else {
                    var errData = await res.json().catch(function() { return {}; });
                    var errorMsg = errData.message || 'Biometric validation was rejected by the server.';
                    if (errData.errors) {
                        var details = Object.values(errData.errors).flat().join(' ');
                        if (details) errorMsg = details;
                    }
                    throw new Error(errorMsg);
                }

            } catch (err) {
                // If it was an abort due to user clicking retry, silently exit
                if (err.name === 'AbortError') {
                    return;
                }

                console.error('WebAuthn Authentication Error:', err);
                var displayMsg = err.message || 'Biometric verification failed.';

                if (err.name === 'NotAllowedError') {
                    // Suppress error banner on automatic initial page load so user can click cleanly
                    if (isInitialAuto) {
                        return;
                    }
                    displayMsg = 'Verification prompt was cancelled, timed out, or no matching credential was found. Click below to try again, or <a href="javascript:location.reload()" style="text-decoration:underline;">reload page</a>.';
                } else if (err.name === 'NotSupportedError') {
                    displayMsg = 'This device or browser does not support the requested authentication key.';
                } else if (err.name === 'SecurityError') {
                    displayMsg = 'Security error: Ensure you are connected over HTTPS (https://christcenteredlipa.com).';
                }

                showError(displayMsg);
            } finally {
                isAuthenticating = false;
                btn.disabled = false;
                btnIcon.innerHTML = '🔒';
                btnText.textContent = 'Verify With This Device';
            }
        }

        // Start one WebAuthn challenge once on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (!hasAutoStarted) {
                hasAutoStarted = true;
                // Small timeout to allow browser layout to complete before triggering OS prompt
                setTimeout(function() {
                    triggerBiometricPrompt({ isInitialAuto: true });
                }, 300);
            }
        });

        // User retry or manual trigger reuses the same page-load challenge
        document.getElementById('triggerScanBtn').addEventListener('click', function() {
            triggerBiometricPrompt({ isInitialAuto: false });
        });
    </script>
</body>
</html>
