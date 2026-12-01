<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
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
        .headline-box {
            font-size: 18px;
            font-weight: 700;
            color: #07095a;
            margin: 14px 0 16px;
        }
        .message-card {
            background: #f8fafc;
            border-left: 4px solid #07095a;
            border-radius: 6px;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 14px;
            color: #334155;
            line-height: 1.6;
        }
        .btn-action {
            display: inline-block;
            background: #07095a;
            color: #d4af37 !important;
            border: 1px solid #d4af37;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 700;
            text-decoration: none;
            font-size: 14px;
            margin-top: 10px;
        }
        .footer {
            background: #f8fafc;
            padding: 20px 28px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CHRIST-CENTERED ACADEMY</h1>
            <p>Official School Advisory & Notification</p>
        </div>

        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>
            <div class="headline-box">{{ $headline }}</div>

            <div class="message-card">
                {!! nl2br(e($bodyMessage)) !!}
            </div>

            @if(!empty($actionUrl))
                <div style="text-align: center; margin: 24px 0;">
                    <a href="{{ $actionUrl }}" class="btn-action" target="_blank" rel="noopener noreferrer">{{ $actionText }}</a>
                </div>
            @endif
        </div>

        <div class="footer">
            Christ-Centered Academy Lipa &bull; Institutional Portal Communications<br>
            Please do not reply directly to this automated email.
        </div>
    </div>
</body>
</html>
