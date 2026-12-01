<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Request</title>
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
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 14px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .info-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .info-label {
            color: #64748b;
            font-weight: 600;
        }
        .info-val {
            color: #07095a;
            font-weight: 700;
        }
        .btn-wrap {
            text-align: center;
            margin: 30px 0 20px;
        }
        .btn {
            background: #07095a;
            color: #ffffff !important;
            padding: 14px 36px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            display: inline-block;
            border: 1px solid #d4af37;
            letter-spacing: 0.3px;
        }
        .expiry-note {
            background: #fffbeb;
            border-left: 4px solid #d4af37;
            padding: 12px 14px;
            border-radius: 6px;
            margin: 20px 0;
            font-size: 12.5px;
            color: #92400e;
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
            <p>Lipa City, Batangas • Portal Security Notification</p>
        </div>

        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>

            @if($studentName)
                <p>We received a password reset request for your child's <strong>CCA Student Portal</strong> account.</p>
            @else
                <p>We received a request to reset the password for your <strong>CCA Portal</strong> account.</p>
            @endif

            <div class="info-card">
                @if($studentName)
                    <div class="info-row">
                        <span class="info-label">Student Name:</span>
                        <span class="info-val">{{ $studentName }}</span>
                    </div>
                @endif
                @if($studentNumber)
                    <div class="info-row">
                        <span class="info-label">Student ID:</span>
                        <span class="info-val">{{ $studentNumber }}</span>
                    </div>
                @endif
                @if($user->email)
                <div class="info-row">
                    <span class="info-label">Account Email:</span>
                    <span class="info-val">{{ $user->email }}</span>
                </div>
                @elseif($user->student_id_number)
                <div class="info-row">
                    <span class="info-label">Login Identifier:</span>
                    <span class="info-val">Student ID ({{ $user->student_id_number }})</span>
                </div>
                @endif
                <div class="info-row">
                    <span class="info-label">Requested At:</span>
                    <span class="info-val">{{ now()->format('F j, Y g:i A') }}</span>
                </div>
            </div>

            <p style="font-size: 13.5px; color: #475569;">
                Click the secure button below to set a new password. If you are resetting this on behalf of your child, you can guide them to choose a strong password:
            </p>

            <div class="btn-wrap">
                <a href="{{ $resetUrl }}" class="btn">Reset Account Password</a>
            </div>

            <div class="expiry-note">
                <strong>⏳ Expiration & Security Notice:</strong><br>
                This password reset link will expire in <strong>60 minutes</strong>. If you or your child did not submit this request, you can safely ignore this email; no changes will be made to the account.
            </div>

            <p style="font-size: 12px; color: #64748b; text-align: center; margin-top: 16px;">
                Direct link: <a href="{{ $resetUrl }}" style="color: #07095a; word-break: break-all;">{{ $resetUrl }}</a>
            </p>
        </div>

        <div class="footer">
            © {{ date('Y') }} Christ-Centered Academy of Lipa City Inc. All rights reserved.<br>
            Security notification dispatched to registered guardian email.
        </div>
    </div>
</body>
</html>
