<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Parent Portal Account is Already Active</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 24px 0;
            color: #1e293b;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.07);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #07095a 0%, #050638 100%);
            padding: 32px 28px;
            text-align: center;
            border-bottom: 3px solid #d4af37;
        }
        .header h1 {
            color: #d4af37;
            margin: 0 0 6px;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header p {
            color: #f1f5f9;
            margin: 0;
            font-size: 13px;
            opacity: 0.92;
        }
        .content {
            padding: 32px 28px;
            line-height: 1.6;
        }
        .greeting {
            font-size: 17px;
            font-weight: 800;
            color: #07095a;
            margin-bottom: 12px;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .card-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }
        .card-title {
            font-size: 14px;
            font-weight: 800;
            color: #07095a;
            margin-bottom: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cred-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 13.5px;
        }
        .cred-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .cred-label {
            color: #64748b;
            font-weight: 600;
        }
        .cred-value {
            color: #07095a;
            font-weight: 700;
            font-family: monospace, Courier, monospace;
            font-size: 14px;
        }
        .forgot-section {
            background: #fffdf5;
            border: 1px solid #fef08a;
            border-radius: 12px;
            padding: 22px;
            margin: 24px 0 16px;
        }
        .forgot-title {
            color: #92400e;
            font-size: 15px;
            font-weight: 800;
            margin: 0 0 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .forgot-desc {
            font-size: 13px;
            color: #78350f;
            margin: 0 0 18px;
            line-height: 1.5;
        }
        .btn-reset {
            display: block;
            text-align: center;
            background: #07095a;
            color: #ffde1b !important;
            padding: 13px 24px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 14px;
            text-decoration: none;
            border: 1px solid #d4af37;
            letter-spacing: 0.4px;
            box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);
        }
        .btn-login {
            display: block;
            text-align: center;
            background: #ffffff;
            color: #07095a !important;
            padding: 11px 24px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13.5px;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            margin-top: 12px;
        }
        .security-notice {
            background: #f1f5f9;
            border-left: 4px solid #94a3b8;
            padding: 12px 16px;
            border-radius: 6px;
            margin: 20px 0;
            font-size: 12px;
            color: #475569;
            line-height: 1.5;
        }
        .footer {
            background: #f8fafc;
            padding: 22px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header --}}
        <div class="header">
            <h1>Christ-Centered Academy</h1>
            <p>Official Institutional & Parent Portal Notification</p>
        </div>

        {{-- Body Content --}}
        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>
            
            <div class="status-pill">
                ✓ Account Status: Currently Active &amp; Verified
            </div>

            <p style="margin: 0 0 16px; color: #475569;">
                An administrative request was made to resend your portal access details. Please be advised that your <strong>e-CCA Parent Portal account is already active</strong>. Your personal password has been safely preserved and was <strong>not changed</strong>.
            </p>

            {{-- Account Information Card --}}
            <div class="card-box">
                <div class="card-title">
                    📋 Your Login Credentials
                </div>

                <div class="cred-row">
                    <span class="cred-label">Login Username (Email):</span>
                    <span class="cred-value">{{ $user->email }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Registered Guardian:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $recipientName }}</span>
                </div>
                @if($student)
                <div class="cred-row">
                    <span class="cred-label">Linked Learner:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $student->full_name }} ({{ $student->student_number }})</span>
                </div>
                @endif
                <div class="cred-row">
                    <span class="cred-label">Password:</span>
                    <span class="cred-value" style="font-family: inherit; color: #047857;">[Your existing personal password]</span>
                </div>
            </div>

            {{-- Password Reset Section --}}
            <div class="forgot-section">
                <div class="forgot-title">
                    🔑 Did you forget your password?
                </div>
                <div class="forgot-desc">
                    If you don't remember your personal password, don't worry! You can easily set a new password right now by clicking the secure button below:
                </div>

                <a href="{{ $resetUrl }}" class="btn-reset" target="_blank">
                    Reset Your Password Now &rarr;
                </a>
            </div>

            {{-- Direct Login Section --}}
            <p style="margin: 20px 0 6px; font-size: 13.5px; color: #475569; text-align: center;">
                If you already remember your password, you can log in directly:
            </p>

            <a href="{{ $loginUrl }}" class="btn-login" target="_blank">
                Open e-CCA Parent Portal Login &rarr;
            </a>

            {{-- Security Notice --}}
            <div class="security-notice">
                <strong>🔒 Security &amp; Data Privacy Notice:</strong><br>
                This password reset link is unique to your account and will expire in 60 minutes. If you did not request this notification, you can safely disregard it. Your password remains protected and your account is secure.
            </div>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <strong>Christ-Centered Academy &bull; Office of Admissions &amp; Registrar</strong><br>
            Lipa City, Batangas, Philippines<br>
            Telephone: (043) 404-9927 &bull; Email: registrar@ccalipacity.edu.ph<br>
            <span style="font-size: 11px; opacity: 0.8;">&copy; {{ date('Y') }} Christ-Centered Academy. All rights reserved.</span>
        </div>
    </div>
</body>
</html>

