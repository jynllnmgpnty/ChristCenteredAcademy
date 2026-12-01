@extends('layouts.dashboard')

@section('title', "Pupil's Accounting File - " . $accountingFile['student_name'])

@section('content')
<div class="no-print" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('admin.billing.accounting-files', ['school_year_id' => $schoolYearId]) }}" class="btn" style="background: #07095a; color: #ffde1b; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 700; font-size: 0.88rem;">
            ← Accounting Files Directory
        </a>
        <a href="{{ route('admin.billing.index', ['school_year_id' => $schoolYearId]) }}" class="btn" style="background: #e2e8f0; color: #1e293b; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 0.88rem;">
            Billing Overview
        </a>
        <a href="{{ route('admin.students.show', $student) }}" class="btn" style="background: #f1f5f9; color: #475569; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 0.88rem;">
            View SIS Profile
        </a>
    </div>

    <div style="display: flex; align-items: center; gap: 12px;">
        <form method="GET" action="{{ route('admin.students.accounting-file', $student) }}" style="margin: 0; display: inline-flex; align-items: center; gap: 8px;">
            <label style="font-size: 0.85rem; font-weight: 600; color: #475569;">Academic Year:</label>
            <select name="school_year_id" onchange="this.form.submit()" style="padding: 6px 12px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem; background: #fff;">
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ $schoolYearId == $sy->id ? 'selected' : '' }}>
                        {{ $sy->name }} {{ $sy->is_current ? '(Current)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>

        <button onclick="window.print()" class="btn" style="background: #07095a; color: #ffde1b; border: none; padding: 8px 20px; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
            <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
            Print / Export PDF
        </button>
    </div>
</div>

<!-- PRINTABLE ACCOUNTING SHEET CONTAINER -->
<div class="accounting-sheet-wrapper">
    <div class="accounting-sheet">
        <!-- School Header -->
        <div class="accounting-header">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="accounting-school-logo">
            <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #07095a; text-transform: uppercase; letter-spacing: 0.5px;">
                Christ Centered Academy of Lipa City Inc.
            </h2>
            <p style="margin: 2px 0 0; font-size: 0.8rem; color: #334155;">
                Purok 1, Inosluban, Lipa City, Batangas &nbsp;|&nbsp; Tel. (043) 404-9927
            </p>
            <p style="margin: 4px 0 8px; font-size: 0.75rem; font-style: italic; color: #475569;">
                "And Jesus grew in wisdom and stature, and in favor with God and men." Luke 2:52
            </p>
            <h3 style="margin: 0 0 16px; font-size: 1.1rem; font-weight: 800; color: #000; text-transform: uppercase; letter-spacing: 1px;">
                Pupil's Accounting File SY {{ $accountingFile['school_year_name'] }}
            </h3>
        </div>

        <!-- Student Accounting Profile Metadata -->
        <div class="accounting-meta-grid">
            <div class="meta-col">
                <div class="meta-row">
                    <span class="meta-label">Name:</span>
                    <span class="meta-line" title="{{ $accountingFile['student_name'] }}">{{ $accountingFile['student_name'] }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Date Enrolled:</span>
                    <span class="meta-line">{{ $accountingFile['date_enrolled'] }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Level:</span>
                    <span class="meta-line">{{ $accountingFile['grade_level'] }}</span>
                </div>
                <div class="meta-row" style="align-items: center;">
                    <span class="meta-label">Discount:</span>
                    <span style="display: inline-flex; align-items: center; gap: 18px; font-size: 0.85rem; font-weight: 600;">
                        <span>Yes <span class="box-check">{{ $accountingFile['has_discount'] ? '✓' : '' }}</span></span>
                        <span>No <span class="box-check">{{ !$accountingFile['has_discount'] ? '✓' : '' }}</span></span>
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">If yes identify:</span>
                    <span class="meta-line" title="{{ $accountingFile['discount_description'] }}">{{ $accountingFile['discount_description'] }}</span>
                </div>
            </div>

            <div class="meta-col">
                <div class="meta-row">
                    <span class="meta-label">Student No.:</span>
                    <span class="meta-line" title="{{ $accountingFile['student_number'] }}{{ ($accountingFile['osf'] > 0 || $accountingFile['tuition_fee'] > 0) ? ' (OSF: ' . number_format($accountingFile['osf']) . ' + TF: ' . number_format($accountingFile['tuition_fee']) . ($accountingFile['activity_fee'] > 0 ? ' + AF: ' . number_format($accountingFile['activity_fee']) : '') . ($accountingFile['robotics'] > 0 ? ' + Rob: ' . number_format($accountingFile['robotics']) : '') . ')' : '' }}">
                        <strong>{{ $accountingFile['student_number'] }}</strong>
                        @if($accountingFile['osf'] > 0 || $accountingFile['tuition_fee'] > 0)
                            <span class="meta-breakdown">
                                (OSF: {{ number_format($accountingFile['osf']) }} + TF: {{ number_format($accountingFile['tuition_fee']) }}{{ $accountingFile['activity_fee'] > 0 ? ' + AF: ' . number_format($accountingFile['activity_fee']) : '' }}{{ $accountingFile['robotics'] > 0 ? ' + Rob: ' . number_format($accountingFile['robotics']) : '' }})
                            </span>
                        @endif
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Total Assessment:</span>
                    <span class="meta-line" style="font-weight: 800;" title="{{ $accountingFile['total_discounts'] > 0 ? 'Gross: ' . number_format($accountingFile['gross_assessment'], 2) . ' - Discounts: ' . number_format($accountingFile['total_discounts'], 2) : '' }}">
                        Php {{ number_format($accountingFile['total_assessment'], 2) }}
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Monthly Tuition Fee:</span>
                    <span class="meta-line">
                        @if($accountingFile['monthly_tuition'])
                            Php {{ number_format($accountingFile['monthly_tuition'], 2) }}
                        @else
                            —
                        @endif
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Due Date:</span>
                    <span class="meta-line">{{ $accountingFile['due_date'] }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Parent's/Guardian's signature:</span>
                    <span class="meta-line"></span>
                </div>
            </div>
        </div>

        <!-- Ledger Table Replica -->
        <table class="accounting-table">
            <thead>
                <tr>
                    <th style="width: 13%;">OR NUMBER</th>
                    <th style="width: 14%;">DATE OF PAYMENT</th>
                    <th style="width: 15%;">TUITION FEE</th>
                    <th style="width: 12%;">OSF</th>
                    <th style="width: 14%;">OTHERS</th>
                    <th style="width: 16%;">BALANCE</th>
                    <th style="width: 16%;">SIGNATURE</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accountingFile['ledger_rows'] as $row)
                <tr>
                    <td style="font-weight: 700; text-align: center;">{{ $row['or_number'] }}</td>
                    <td style="text-align: center;">{{ $row['payment_date'] }}</td>
                    <td style="text-align: right; padding-right: 12px;">
                        {{ $row['tuition_fee'] }}
                        @if(!empty($row['period']) && $row['tuition_raw'] > 0)
                            <div style="font-size: 0.65rem; color: #475569;">{{ $row['period'] }}</div>
                        @endif
                    </td>
                    <td style="text-align: right; padding-right: 12px;">{{ $row['osf'] }}</td>
                    <td style="text-align: right; padding-right: 12px;">{{ $row['others'] }}</td>
                    <td style="text-align: right; font-weight: 800; padding-right: 12px;">{{ $row['balance'] }}</td>
                    <td style="text-align: center;">&nbsp;</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 18px; color: #64748b; font-style: italic;">
                        No payment transactions recorded for this academic year yet.
                    </td>
                </tr>
                @endforelse

                <!-- Blank filler rows matching physical form -->
                @for($i = 0; $i < $accountingFile['blank_row_count']; $i++)
                <tr class="blank-row">
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
                @endfor
            </tbody>
        </table>

        <!-- Signatures & Acknowledgment Footer -->
        <div class="accounting-footer">
            <div class="sig-block">
                <span class="sig-title">Prepared by:</span>
                <div class="sig-line"></div>
            </div>
            <div class="sig-block">
                <span class="sig-title">Noted by:</span>
                <div class="sig-line"></div>
            </div>
        </div>
    </div>
</div>

<style>
/* Modern Screen Styling */
.accounting-sheet-wrapper {
    background: #525659;
    padding: 24px;
    border-radius: 8px;
    display: flex;
    justify-content: center;
}

.accounting-sheet {
    background: #ffffff;
    width: 100%;
    max-width: 900px;
    min-height: 1050px;
    padding: 36px 44px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.25);
    font-family: 'Times New Roman', Times, serif;
    color: #000000;
    box-sizing: border-box;
    overflow: hidden;
}

.accounting-header {
    position: relative;
    text-align: center;
    border-bottom: 2px solid #000;
    padding-bottom: 10px;
    margin-bottom: 14px;
    min-height: 80px;
}

.accounting-school-logo {
    position: absolute;
    left: 0;
    top: 2px;
    width: 78px;
    height: 78px;
    object-fit: contain;
}

@media (max-width: 640px) {
    .accounting-school-logo {
        position: static;
        display: block;
        margin: 0 auto 10px;
    }
}

.accounting-meta-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 20px;
    margin-bottom: 14px;
    font-size: 0.88rem;
    width: 100%;
    box-sizing: border-box;
}

.meta-col {
    min-width: 0;
    overflow: hidden;
}

.meta-row {
    display: flex;
    align-items: flex-end;
    margin-bottom: 5px;
    min-height: 22px;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.meta-label {
    font-weight: 700;
    white-space: nowrap;
    margin-right: 8px;
    color: #000;
    font-size: 0.88rem;
    flex-shrink: 0;
}

.meta-line {
    flex: 1 1 0%;
    min-width: 0;
    border-bottom: 1px solid #000;
    padding: 0 4px;
    font-size: 0.86rem;
    min-height: 18px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-sizing: border-box;
}

.meta-breakdown {
    font-size: 0.65rem;
    color: #475569;
    margin-left: 4px;
    letter-spacing: -0.2px;
    font-weight: normal;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 170px;
    display: inline-block;
    vertical-align: bottom;
}

.box-check {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 1px solid #000;
    vertical-align: middle;
    text-align: center;
    line-height: 15px;
    font-weight: 800;
    font-size: 11px;
    margin-left: 4px;
}

.accounting-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 0.85rem;
    border: 1.5px solid #000;
    box-sizing: border-box;
}

.accounting-table th,
.accounting-table td {
    border: 1px solid #000;
    padding: 6px 8px;
    height: 26px;
    box-sizing: border-box;
    word-wrap: break-word;
}

.accounting-table th:last-child,
.accounting-table td:last-child {
    border-right: 1.5px solid #000 !important;
}

.accounting-table th:first-child,
.accounting-table td:first-child {
    border-left: 1.5px solid #000 !important;
}

.accounting-table th {
    background-color: #f8fafc;
    font-weight: 800;
    text-align: center;
    font-size: 0.82rem;
    letter-spacing: 0.3px;
    color: #000;
}

.blank-row td {
    height: 28px;
}

.accounting-footer {
    display: flex;
    justify-content: space-between;
    margin-top: 50px;
    padding: 0 20px;
}

.sig-block {
    width: 38%;
}

.sig-title {
    font-weight: 700;
    font-size: 0.88rem;
    display: block;
    margin-bottom: 30px;
}

.sig-line {
    border-bottom: 1px solid #000;
    height: 1px;
    width: 100%;
}

/* Print Specific Rules */
@media print {
    @page {
        size: letter portrait;
        margin: 0.35in 0.4in;
    }

    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    .no-print,
    .topbar,
    .sidebar,
    .dashboard-footer,
    #offline-banner,
    header,
    nav,
    aside,
    footer,
    .app-header {
        display: none !important;
    }

    .dashboard-layout,
    .main-content,
    .page-content,
    .dashboard-content-shell {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        min-height: auto !important;
        display: block !important;
        background: transparent !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    .accounting-sheet-wrapper {
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        display: block !important;
        width: 100% !important;
        overflow: visible !important;
    }

    .accounting-sheet {
        max-width: 100% !important;
        width: 100% !important;
        box-shadow: none !important;
        padding: 0 4px !important;
        margin: 0 !important;
        min-height: auto !important;
        page-break-inside: avoid;
        break-inside: avoid;
        box-sizing: border-box !important;
        overflow: visible !important;
    }

    .accounting-header {
        position: relative !important;
        text-align: center !important;
        border-bottom: 2px solid #000 !important;
        padding-bottom: 8px !important;
        margin-bottom: 10px !important;
        page-break-inside: avoid;
    }

    .accounting-school-logo {
        position: absolute !important;
        left: 0 !important;
        top: 2px !important;
        width: 78px !important;
        height: 78px !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .accounting-meta-grid {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
        margin-bottom: 10px !important;
        gap: 16px !important;
        width: 100% !important;
        box-sizing: border-box !important;
        page-break-inside: avoid;
    }

    .meta-col {
        min-width: 0 !important;
        overflow: hidden !important;
    }

    .meta-row {
        display: flex !important;
        align-items: flex-end !important;
        margin-bottom: 4px !important;
        min-height: 20px !important;
        width: 100% !important;
        min-width: 0 !important;
        box-sizing: border-box !important;
    }

    .meta-line {
        flex: 1 1 0% !important;
        min-width: 0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        box-sizing: border-box !important;
    }

    .accounting-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        border: 1.5px solid #000 !important;
        margin-top: 6px !important;
        font-size: 0.80rem !important;
        page-break-inside: avoid;
        break-inside: avoid;
        box-sizing: border-box !important;
    }

    .accounting-table th,
    .accounting-table td {
        padding: 3px 4px !important;
        height: 22px !important;
        border: 1px solid #000 !important;
        box-sizing: border-box !important;
    }

    .accounting-table th:last-child,
    .accounting-table td:last-child {
        border-right: 1.5px solid #000 !important;
    }

    .accounting-table th:first-child,
    .accounting-table td:first-child {
        border-left: 1.5px solid #000 !important;
    }

    .accounting-table th {
        background-color: #f1f5f9 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .blank-row td {
        height: 22px !important;
    }

    .accounting-footer {
        margin-top: 20px !important;
        padding: 0 16px !important;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .sig-title {
        margin-bottom: 22px !important;
    }
}
</style>

@if(request()->boolean('print'))
<script @nonce>
window.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() { window.print(); }, 350);
});
</script>
@endif
@endsection
