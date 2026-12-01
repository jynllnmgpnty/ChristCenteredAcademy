<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Portal Account Activation</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 24px 0;
            color: #1e293b;
        }
        .container {
            max-width: 620px;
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
        
        /* Credential Box Base */
        .credential-box {
            border-radius: 12px;
            padding: 22px;
            margin: 22px 0;
        }
        .box-title {
            display: flex;
            align-items: center;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }
        
        /* Child Box (Navy Tint) */
        .child-box {
            background: #f8fafc;
            border: 2px solid #cbd5e1;
        }
        .child-box .box-title {
            color: #07095a;
        }

        /* Parent Box (Gold Tint) */
        .parent-box {
            background: #fdfbf7;
            border: 2px solid #ecdca9;
        }
        .parent-box .box-title {
            color: #92400e;
        }

        .cred-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            color: #0f172a;
            font-weight: 700;
            text-align: right;
            font-family: monospace, Courier, monospace;
            font-size: 14px;
        }
        .pwd-badge {
            background: #07095a;
            color: #d4af37 !important;
            padding: 5px 12px;
            border-radius: 6px;
            letter-spacing: 1px;
            display: inline-block;
            font-size: 14px;
            font-weight: 800;
        }
        .action-btn {
            display: block;
            text-align: center;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            margin-top: 14px;
        }
        .btn-student {
            background: #07095a;
            color: #ffffff !important;
        }
        .btn-parent {
            background: #b45309;
            color: #ffffff !important;
        }

        .security-notice {
            background: #fffbeb;
            border-left: 4px solid #d4af37;
            padding: 14px 18px;
            border-radius: 8px;
            margin: 24px 0 16px;
            font-size: 13px;
            color: #92400e;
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
            <h1>Christ Centered Academy</h1>
            <p>Official Institutional & Parent Portal Activation Notice</p>
        </div>

        {{-- Body Content --}}
        <div class="content">
            <div class="greeting">Dear {{ $parentRecord->full_name }},</div>
            <p style="margin: 0 0 16px; color: #475569;">
                The School Registrar has officially verified and activated the Student Information Sheet (SIS) profile for <strong>{{ $student->full_name }}</strong>. 
            </p>
            <p style="margin: 0 0 20px; color: #475569;">
                Below are the official login credentials provisioned for <strong>both you and your child</strong>. You can use these credentials to access the e-CCA student grade books, academic progress, and parent communication portal.
            </p>

            {{-- 1. CHILD'S CREDENTIAL BOX --}}
            <div class="credential-box child-box">
                <div class="box-title">
                    🎓 Student Portal Credentials (For Your Child)
                </div>
                
                <div class="cred-row">
                    <span class="cred-label">Student Name:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $student->full_name }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Student ID (Login ID):</span>
                    <span class="cred-value" style="color: #07095a; font-weight: 800;">{{ $student->student_number }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Grade Level:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $student->grade_level }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Student Password:</span>
                    <span class="cred-value">
                        @if(!empty($studentPassword))
                            <span class="pwd-badge">{{ $studentPassword }}</span>
                        @else
                            <span style="font-family: inherit; font-size: 13px; color: #15803d; font-weight: 700;">
                                ✓ Use existing student password (Already Active)
                            </span>
                        @endif
                    </span>
                </div>

                <a href="{{ $studentLoginUrl }}" class="action-btn btn-student" target="_blank">
                    Open Student Portal Login &rarr;
                </a>
            </div>

            {{-- 2. PARENT'S CREDENTIAL BOX --}}
            <div class="credential-box parent-box">
                <div class="box-title">
                    👨‍👩‍👧 Parent Portal Credentials (For Parent / Guardian)
                </div>

                <div class="cred-row">
                    <span class="cred-label">Parent / Guardian:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $parentRecord->full_name }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Login Gmail (Username):</span>
                    <span class="cred-value">{{ $parentUser->email }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Linked Student:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $student->full_name }} ({{ $parentRecord->pivot->relationship ?? 'Child' }})</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Parent Password:</span>
                    <span class="cred-value">
                        @if(!empty($parentPassword))
                            <span class="pwd-badge" style="background: #92400e; color: #fffbeb !important;">{{ $parentPassword }}</span>
                        @else
                            <span style="font-family: inherit; font-size: 13px; color: #15803d; font-weight: 700;">
                                ✓ Use your existing parent password
                            </span>
                        @endif
                    </span>
                </div>

                <a href="{{ $parentLoginUrl }}" class="action-btn btn-parent" target="_blank">
                    Open Parent Portal Login &rarr;
                </a>
            </div>

            {{-- Security Notice --}}
            <div class="security-notice">
                <strong>🔒 Security &amp; Access Policy:</strong><br>
                @if(!empty($studentPassword) && !empty($parentPassword))
                    For data privacy and institutional safety, both accounts are provisioned with a temporary password requirement. Upon first logging in, the system will prompt you and your child to create a private, permanent password.
                @elseif(!empty($parentPassword))
                    A temporary password has been issued for the Parent Portal. Your child's student account is already active and their established personal password remains unchanged.
                @elseif(!empty($studentPassword))
                    A temporary password has been issued for the Student Portal. Your parent portal account remains active with your existing password.
                @else
                    Both student and parent accounts are currently active. Established passwords remain active and unchanged.
                @endif
            </div>

            <p style="margin: 20px 0 0; font-size: 13px; color: #64748b;">
                If you did not register your child at Christ Centered Academy or believe you received this message in error, please contact the Office of the Registrar immediately.
            </p>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <strong>Christ Centered Academy &bull; Office of Admissions & Registrar</strong><br>
            Lipa City, Batangas, Philippines<br>
            Telephone: (043) 404-9927 &bull; Email: registrar@ccalipacity.edu.ph<br>
            <span style="font-size: 11px; opacity: 0.8;">&copy; {{ date('Y') }} Christ Centered Academy. All rights reserved.</span>
        </div>
    </div>
</body>
</html>
