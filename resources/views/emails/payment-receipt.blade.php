<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Payment Receipt</title>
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
        .receipt-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #cbd5e1;
            font-size: 14px;
        }
        .receipt-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .receipt-label {
            color: #64748b;
            font-weight: 600;
        }
        .receipt-value {
            font-weight: 700;
            color: #0f172a;
            text-align: right;
        }
        .amount-highlight {
            font-size: 18px;
            color: #16a34a;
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
            <p>Official Cashier Payment Confirmation & Receipt</p>
        </div>

        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>
            <p>
                We gratefully confirm receipt of your tuition / fee payment for student <strong>{{ $studentName }}</strong> (ID: {{ $studentNumber }}). The details of this official transaction are recorded below:
            </p>

            <div class="receipt-card">
                <div class="receipt-row">
                    <span class="receipt-label">Official Receipt (OR) Number:</span>
                    <span class="receipt-value">{{ $payment->or_number ?: 'N/A (Cashier Generated)' }}</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Payment Date:</span>
                    <span class="receipt-value">{{ \Carbon\Carbon::parse($payment->payment_date)->format('F d, Y') }}</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Payment Method:</span>
                    <span class="receipt-value">{{ strtoupper($payment->payment_method) }}</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Fee Item / Purpose:</span>
                    <span class="receipt-value">{{ $payment->studentFee?->feeStructure?->name ?? ($payment->allocations->first()?->studentFee?->feeStructure?->name ?? 'Tuition & Miscellaneous') }}</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Amount Paid:</span>
                    <span class="receipt-value amount-highlight">₱{{ number_format($payment->amount, 2) }}</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Remaining Balance:</span>
                    <span class="receipt-value">₱{{ number_format($payment->studentFee?->balance ?? 0, 2) }}</span>
                </div>
                @if($payment->remarks)
                <div class="receipt-row">
                    <span class="receipt-label">Remarks:</span>
                    <span class="receipt-value">{{ $payment->remarks }}</span>
                </div>
                @endif
            </div>

            <p style="font-size: 13px; color: #475569;">
                You may also view your complete historical statement of account, ledger breakdowns, and payment history at any time through the <strong>e-CCA Parent Portal</strong>.
            </p>
        </div>

        <div class="footer">
            Christ-Centered Academy Lipa &bull; Financial Administration & Cashier Office<br>
            For billing inquiries or reconciliation, please contact <strong>finance@ccalipa.edu.ph</strong>
        </div>
    </div>
</body>
</html>
