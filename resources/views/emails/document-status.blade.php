<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Request Update</title>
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
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
            margin: 12px 0 20px;
            text-transform: uppercase;
        }
        .status-ready { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .status-released { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .status-rejected { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .status-processing { background: #fef9c3; color: #a16207; border: 1px solid #fde047; }

        .details-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .details-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #cbd5e1;
            font-size: 14px;
        }
        .details-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .details-label {
            color: #64748b;
            font-weight: 600;
        }
        .details-value {
            font-weight: 700;
            color: #0f172a;
            text-align: right;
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
            <p>Office of the School Registrar</p>
        </div>

        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>
            <p>
                This is an official advisory regarding the document request submitted for student <strong>{{ $studentName }}</strong>.
            </p>

            @php
                $statusClass = match($document->status) {
                    'ready' => 'status-ready',
                    'released' => 'status-released',
                    'rejected' => 'status-rejected',
                    default => 'status-processing',
                };
            @endphp
            <div>
                <span class="status-badge {{ $statusClass }}">
                    Status: {{ $statusTitle }}
                </span>
            </div>

            <div class="details-card">
                <div class="details-row">
                    <span class="details-label">Tracking Number:</span>
                    <span class="details-value">{{ $document->tracking_number }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Document Type:</span>
                    <span class="details-value">{{ $document->documentType->name ?? 'Official Record' }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Copies Requested:</span>
                    <span class="details-value">{{ $document->quantity }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Purpose:</span>
                    <span class="details-value">{{ $document->purpose }}</span>
                </div>
                @if($document->remarks)
                <div class="details-row">
                    <span class="details-label">Registrar Remarks:</span>
                    <span class="details-value">{{ $document->remarks }}</span>
                </div>
                @endif
            </div>

            @if($document->status === 'ready')
            <p style="font-size: 13px; color: #15803d; font-weight: 600;">
                Notice: Please present the tracking number above at the Registrar's Window during official office hours (Monday - Friday, 8:00 AM to 4:00 PM) to claim your document.
            </p>
            @endif
        </div>

        <div class="footer">
            Christ-Centered Academy Lipa &bull; Office of the Registrar<br>
            For questions, please contact <strong>registrar@ccalipa.edu.ph</strong>
        </div>
    </div>
</body>
</html>
