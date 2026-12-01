<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Forgot Password - Christ-Centered Academy</title>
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
            max-width: 480px;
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
            width: 58px;
            height: 58px;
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

        .sis-notice {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #2563eb;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.8rem;
            color: #1e40af;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.45;
        }

        .sis-notice i {
            width: 18px;
            height: 18px;
            color: #2563eb;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .status-alert {
            background: rgba(46, 204, 113, 0.1);
            border-left: 4px solid var(--success);
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.84rem;
            color: #15803d;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .status-alert i {
            width: 20px;
            height: 20px;
            color: var(--success);
            flex-shrink: 0;
            margin-top: 1px;
        }

        .error-alert {
            background: rgba(231, 76, 60, 0.1);
            border-left: 4px solid var(--error);
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.82rem;
            color: var(--error);
            line-height: 1.45;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.83rem;
            margin-bottom: 6px;
            color: var(--navy-dark);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap i {
            position: absolute;
            left: 14px;
            color: var(--text-muted);
            width: 18px;
            height: 18px;
        }

        .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 42px;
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

        .back-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.82rem;
        }

        .back-link a {
            color: var(--navy-dark);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo">
            <h1>CHRIST-CENTERED ACADEMY</h1>
            <p>Portal Account Password Recovery</p>
        </div>

        <div class="auth-body">
            @if(session('status'))
                <div class="status-alert">
                    <i data-lucide="check-circle-2"></i>
                    <div>
                        <strong>Reset Email Sent:</strong><br>
                        {{ session('status') }}
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="error-alert">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="sis-notice">
                <i data-lucide="info"></i>
                <div>
                    <strong>SIS Guardian Routing:</strong> For student portal accounts, the security reset link will be automatically sent to the <strong>Parent/Guardian Gmail address</strong> recorded in your official SIS file.
                </div>
            </div>

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="identifier">Student ID Number / LRN / Email</label>
                    <div class="input-wrap">
                        <i data-lucide="user-search"></i>
                        <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}" required placeholder="e.g. 2026-0001 or juan@gmail.com" autofocus>
                    </div>
                    <small style="color: var(--text-muted); display: block; margin-top: 5px; font-size: 0.75rem;">
                        Students can enter their Student Number (e.g. 2026-0001) or LRN. Parents can enter their registered email.
                    </small>
                </div>

                <x-turnstile />

                <button type="submit" class="btn-submit">
                    <i data-lucide="send" style="width: 16px; height: 16px;"></i> Send Password Reset Link
                </button>
            </form>

            <div class="back-link">
                <a href="{{ route('login', ['portal' => $portal]) }}">
                    <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Return to Sign In
                </a>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        const pwdForm = document.querySelector('form[action*="password"]');
        if (pwdForm) {
            pwdForm.addEventListener('submit', (e) => {
                if (pwdForm.dataset.submitting === 'true') {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }
                pwdForm.dataset.submitting = 'true';
                const btn = pwdForm.querySelector('button[type="submit"]');
                if (btn) {
                    btn.style.pointerEvents = 'none';
                    btn.style.opacity = '0.75';
                    btn.innerHTML = '<i data-lucide="loader" style="width: 16px; height: 16px;"></i> Sending Request...';
                    if (window.lucide) lucide.createIcons();
                }
                setTimeout(() => {
                    delete pwdForm.dataset.submitting;
                    if (btn) {
                        btn.style.pointerEvents = '';
                        btn.style.opacity = '';
                        btn.innerHTML = '<i data-lucide="send" style="width: 16px; height: 16px;"></i> Send Password Reset Link';
                        if (window.lucide) lucide.createIcons();
                    }
                }, 10000);
            });
        }
    </script>
</body>
</html>
