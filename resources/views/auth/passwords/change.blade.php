<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Set Personal Password - Christ-Centered Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --navy-dark: #07095a;
            --navy-deep: #050638;
            --gold-primary: #d4af37;
            --gold-light: #fef3c7;
            --error: #e74c3c;
            --success: #2ecc71;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #050638 0%, #07095a 60%, #1e1b4b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: var(--text-dark);
        }

        .auth-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 500px;
            overflow: hidden;
            border: 1px solid rgba(212, 175, 55, 0.25);
        }

        .auth-header {
            background: linear-gradient(135deg, #07095a 0%, #050638 100%);
            padding: 28px 24px;
            text-align: center;
            color: white;
            position: relative;
            border-bottom: 3px solid var(--gold-primary);
        }

        .auth-header img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 2px solid var(--gold-primary);
            background: white;
            padding: 4px;
            margin-bottom: 12px;
        }

        .auth-header h1 {
            font-family: 'Cinzel', serif;
            font-size: 1.25rem;
            color: var(--gold-primary);
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }

        .auth-header p {
            font-size: 0.8rem;
            color: #e2e8f0;
            opacity: 0.9;
        }

        .auth-body {
            padding: 28px 24px;
        }

        .notice-box {
            background: #fffbeb;
            border-left: 4px solid var(--gold-primary);
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.82rem;
            color: #92400e;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.4;
        }

        .notice-box i {
            width: 18px;
            height: 18px;
            color: #d97706;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.82rem;
            margin-bottom: 6px;
            color: var(--navy-dark);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input {
            width: 100%;
            padding: 11px 40px 11px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        .input-wrap input:focus {
            outline: none;
            border-color: var(--navy-dark);
            box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
        }

        .toggle-pwd {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }

        .error-msg {
            color: var(--error);
            font-size: 0.75rem;
            margin-top: 4px;
            display: block;
            font-weight: 500;
        }

        .pwd-reqs {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px;
            margin: 16px 0 20px;
            font-size: 0.75rem;
        }

        .pwd-reqs-title {
            font-weight: 700;
            color: var(--navy-dark);
            margin-bottom: 6px;
        }

        .req-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
            margin-bottom: 4px;
            transition: color 0.15s ease;
        }

        .req-item.valid {
            color: var(--success);
            font-weight: 600;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: var(--navy-dark);
            color: var(--gold-primary);
            border: 1px solid var(--gold-primary);
            border-radius: 10px;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: var(--navy-deep);
            box-shadow: 0 4px 12px rgba(7, 9, 90, 0.3);
            transform: translateY(-1px);
        }

        .logout-wrap {
            text-align: center;
            margin-top: 16px;
        }

        .logout-wrap button {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 0.8rem;
            cursor: pointer;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo">
            <h1>CHRIST-CENTERED ACADEMY</h1>
            <p>First-Time Login: Set Your Personal Password</p>
        </div>

        <div class="auth-body">
            <div class="notice-box">
                <i data-lucide="shield-alert"></i>
                <div>
                    <strong>Mandatory Security Update:</strong> You are currently logged in using a temporary password. Please establish a strong, private password to secure your account.
                </div>
            </div>

            @if(session('warning'))
                <div style="background: rgba(231, 76, 60, 0.1); border-left: 3px solid var(--error); padding: 10px; border-radius: 6px; color: var(--error); font-size: 0.8rem; margin-bottom: 16px;">
                    {{ session('warning') }}
                </div>
            @endif

            <form action="{{ route('password.change.update') }}" method="POST" id="changePasswordForm">
                @csrf

                {{-- Current / Temporary Password --}}
                <div class="form-group">
                    <label for="current_password">Current / Temporary Password</label>
                    <div class="input-wrap">
                        <input type="password" name="current_password" id="current_password" required placeholder="Enter the temporary password received">
                        <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('current_password', this)">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- New Password --}}
                <div class="form-group">
                    <label for="new_password">New Personal Password</label>
                    <div class="input-wrap">
                        <input type="password" name="new_password" id="new_password" required placeholder="Minimum 8 characters">
                        <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('new_password', this)">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                    @error('new_password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div class="form-group">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <div class="input-wrap">
                        <input type="password" name="new_password_confirmation" id="new_password_confirmation" required placeholder="Re-type new password">
                        <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('new_password_confirmation', this)">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                {{-- Live Checklist --}}
                <div class="pwd-reqs">
                    <div class="pwd-reqs-title">Password Requirements:</div>
                    <div class="req-item" id="req_len"><i data-lucide="circle" style="width: 12px; height: 12px;"></i> At least 8 characters</div>
                    <div class="req-item" id="req_upper"><i data-lucide="circle" style="width: 12px; height: 12px;"></i> Uppercase letter (A-Z)</div>
                    <div class="req-item" id="req_lower"><i data-lucide="circle" style="width: 12px; height: 12px;"></i> Lowercase letter (a-z)</div>
                    <div class="req-item" id="req_num"><i data-lucide="circle" style="width: 12px; height: 12px;"></i> Number (0-9)</div>
                    <div class="req-item" id="req_spec"><i data-lucide="circle" style="width: 12px; height: 12px;"></i> Special character (!@#$%&*?_-)</div>
                </div>

                <button type="submit" class="btn-submit">
                    <i data-lucide="lock" style="width: 16px; height: 16px;"></i> Save Password & Enter Portal
                </button>
            </form>

            <div class="logout-wrap">
                <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Are you sure you want to log out of your session?');">
                    @csrf
                    <button type="submit">Log out and return to sign in</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('svg') || btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<i data-lucide="eye-off" style="width: 16px; height: 16px;"></i>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<i data-lucide="eye" style="width: 16px; height: 16px;"></i>';
            }
            lucide.createIcons();
        }

        const newPwdInput = document.getElementById('new_password');
        const reqLen = document.getElementById('req_len');
        const reqUpper = document.getElementById('req_upper');
        const reqLower = document.getElementById('req_lower');
        const reqNum = document.getElementById('req_num');
        const reqSpec = document.getElementById('req_spec');

        function updateReq(el, isValid) {
            if (isValid) {
                el.classList.add('valid');
                el.querySelector('svg, i').setAttribute('data-lucide', 'check-circle-2');
            } else {
                el.classList.remove('valid');
                el.querySelector('svg, i').setAttribute('data-lucide', 'circle');
            }
        }

        newPwdInput.addEventListener('input', function() {
            const val = this.value;
            updateReq(reqLen, val.length >= 8);
            updateReq(reqUpper, /[A-Z]/.test(val));
            updateReq(reqLower, /[a-z]/.test(val));
            updateReq(reqNum, /[0-9]/.test(val));
            updateReq(reqSpec, /[!@#$%&*?_\-]/.test(val));
            lucide.createIcons();
        });
    </script>
</body>
</html>
