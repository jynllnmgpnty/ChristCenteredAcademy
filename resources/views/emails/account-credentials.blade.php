<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Login Credentials</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px 0;
            color: #1e293b;
        }
        .container {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #07095a 0%, #050638 100%);
            padding: 32px 24px;
            text-align: center;
            border-bottom: 3px solid #d4af37;
        }
        .header h1 {
            color: #d4af37;
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header p {
            color: #f1f5f9;
            margin: 0;
            font-size: 13px;
            opacity: 0.9;
        }
        .content {
            padding: 32px 28px;
            line-height: 1.6;
        }
        .greeting {
            font-size: 16px;
            font-weight: 700;
            color: #07095a;
            margin-bottom: 12px;
        }
        .credentials-card {
            background: #fdfbf7;
            border: 1px solid #ecdca9;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .cred-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 14px;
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
            text-align: right;
            font-family: monospace, Courier, monospace;
            font-size: 15px;
        }
        .pwd-highlight {
            background: #07095a;
            color: #d4af37 !important;
            padding: 4px 10px;
            border-radius: 6px;
            letter-spacing: 1px;
            display: inline-block;
        }
        .alert-box {
            background: #fffbeb;
            border-left: 4px solid #d4af37;
            padding: 14px 16px;
            border-radius: 6px;
            margin: 20px 0;
            font-size: 13px;
            color: #92400e;
            line-height: 1.5;
        }
        .btn-wrap {
            text-align: center;
            margin: 28px 0 16px;
        }
        .btn {
            background: #07095a;
            color: #ffffff !important;
            padding: 13px 32px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            display: inline-block;
            border: 1px solid #d4af37;
        }
        .footer {
            background: #f8fafc;
            padding: 20px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Christ-Centered Academy</h1>
            <p>Lipa City, Batangas • Official Portal Credentials</p>
        </div>

        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>

            @if($user->isStudent())
                <p>A new <strong>Student Portal</strong> account has been created for your child, <strong>{{ $user->name }}</strong>.</p>
            @elseif($user->isParent())
                <p>Welcome to the <strong>e-CCA Parent Portal</strong>. Your parent portal account has been officially registered and activated.</p>
            @elseif($user->isTeacher())
                <p>Welcome to the <strong>CCA Faculty Portal</strong>. Your teaching staff account has been set up.</p>
            @else
                <p>An administrative account has been provisioned for you on the <strong>CCA Website Portal</strong>.</p>
            @endif

            <div class="credentials-card">
                @if($user->isStudent() && $studentNumber)
                    <div class="cred-row">
                        <span class="cred-label">Student ID Number:</span>
                        <span class="cred-value">{{ $studentNumber }}</span>
                    </div>
                @endif
                <div class="cred-row">
                    <span class="cred-label">Login Identifier:</span>
                    <span class="cred-value">{{ $user->email }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Assigned Role:</span>
                    <span class="cred-value">{{ ucfirst($user->role) }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Temporary Password:</span>
                    <span class="cred-value pwd-highlight">{{ $temporaryPassword }}</span>
                </div>
            </div>

            <div class="alert-box">
                <strong>🔒 Mandatory Security Notice:</strong><br>
                For account security, this system-generated temporary password is valid for initial login only. You will be automatically prompted to <strong>change the default password to a strong personal password</strong> immediately upon first sign-in before accessing the dashboard.
            </div>

            <div class="btn-wrap">
                <a href="{{ $loginUrl }}" class="btn">Log In to CCA Portal</a>
            </div>

            <p style="font-size: 12px; color: #64748b; text-align: center; margin-top: 16px;">
                Direct link: <a href="{{ $loginUrl }}" style="color: #07095a; word-break: break-all;">{{ $loginUrl }}</a>
            </p>
        </div>

        <div class="footer">
            © {{ date('Y') }} Christ-Centered Academy of Lipa City Inc. All rights reserved.<br>
            This automated email contains confidential credentials. Please do not reply directly to this address.
        </div>
    </div>
</body>
</html>
