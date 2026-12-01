@extends('layouts.dashboard')

@section('title', 'Payment Transactions - Financial Management')
@section('page_title', 'Payment Transactions')

@section('content')
<style>
    /* Screen Styles */
    .settlement-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 24px;
        border: 1px solid var(--gray-200);
        box-shadow: 0 2px 10px rgba(0,0,0,0.03);
    }

    .settlement-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .settlement-kpi-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px 20px;
        position: relative;
        overflow: hidden;
    }

    .settlement-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #07095a;
    }

    .settlement-kpi-card.kpi-gcash::before { background: #007dfe; }
    .settlement-kpi-card.kpi-cash::before { background: #059669; }
    .settlement-kpi-card.kpi-count::before { background: #d4af37; }

    .kpi-title {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 4px;
    }

    .kpi-amount {
        font-family: 'Outfit', sans-serif;
        font-size: 1.6rem;
        font-weight: 800;
        color: #07095a;
        line-height: 1.2;
    }

    /* Settlement Table matching executive accounting ledger template */
    .settlement-table-wrapper {
        width: 100%;
        overflow-x: auto;
        margin-top: 16px;
        border-radius: 8px;
        box-shadow: 0 1px 4px rgba(7, 9, 90, 0.04);
    }

    .settlement-table {
        width: 100%;
        border-collapse: collapse;
        font-family: 'Outfit', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 0.9rem;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        background: #ffffff;
    }

    .settlement-table th,
    .settlement-table td {
        border: 1px solid #e2e8f0;
        padding: 9px 12px;
        vertical-align: middle;
    }

    .settlement-table thead th {
        background: #f8fafc;
        color: #07095a;
        font-weight: 800;
        text-align: center;
        border-bottom: 2px solid #07095a;
        white-space: nowrap;
        font-size: 0.86rem;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .settlement-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .settlement-table tbody tr:nth-child(even) td {
        background-color: #fafbfc;
    }

    /* Footer / Summary Rows */
    .settlement-table tfoot td {
        border: 1px solid #e2e8f0;
        padding: 9px 14px;
        font-size: 0.92rem;
    }

    .settlement-table .col-date {
        text-align: center;
        white-space: nowrap;
        width: 125px;
    }

    .settlement-table .col-receipt {
        text-align: center;
        white-space: nowrap;
        font-weight: 700;
        font-family: monospace;
        color: #07095a;
        width: 100px;
    }

    .settlement-table .col-grade {
        text-align: center;
        width: 90px;
        font-weight: 600;
    }

    .settlement-table .col-pupil {
        text-align: left;
        font-weight: 700;
        color: #0f172a;
    }

    .settlement-table .col-kind {
        text-align: left;
        color: #334155;
    }

    .settlement-table .col-mode {
        text-align: center;
        font-weight: 600;
        width: 110px;
    }

    .settlement-table .col-amount {
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
        width: 140px;
        padding-right: 16px;
    }

    .settlement-table .col-actions {
        text-align: center;
        white-space: nowrap;
        width: 90px;
    }

    /* Print Header & Signatures */
    .settlement-print-header,
    .settlement-print-signatures {
        display: none;
    }

    @media print {
        @page {
            size: portrait;
            margin: 0 !important; /* Completely removes browser URL/page link, date, and page 1/1 */
        }

        *, *::before, *::after {
            box-sizing: border-box !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body, html {
            background: #ffffff !important;
            color: #0f172a !important;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
            font-size: 8.5pt !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Hide all portal elements and interactive controls */
        .sidebar, 
        .topbar, 
        .app-header, 
        .portal-header, 
        .no-print, 
        .settlement-kpi-grid, 
        .settlement-filter-card, 
        .pagination-container,
        .btn, 
        nav, 
        header, 
        footer {
            display: none !important;
        }

        .main-content, 
        .dashboard-content, 
        .container {
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            width: 100% !important;
            max-width: 100% !important;
            background: #ffffff !important;
        }

        .settlement-card {
            margin: 0 !important;
            padding: 10mm 14mm !important;
            border: none !important;
            box-shadow: none !important;
            width: 100% !important;
            max-width: 100% !important;
            background: #ffffff !important;
        }

        /* Institutional Print Header */
        .settlement-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #07095a;
        }

        .print-header-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin-bottom: 8px;
        }

        .print-header-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        .print-header-text {
            text-align: left;
        }

        .print-school-name {
            font-size: 13pt;
            font-weight: 800;
            color: #07095a;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0;
            line-height: 1.2;
        }

        .print-school-sub {
            font-size: 8.5pt;
            font-weight: 700;
            color: #334155;
            margin: 2px 0 0 0;
        }

        .print-school-meta {
            font-size: 7.5pt;
            color: #64748b;
            margin: 1px 0 0 0;
        }

        .print-report-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 8pt;
            margin-top: 6px;
        }

        .print-meta-left {
            color: #0f172a;
            font-weight: 700;
        }

        .print-meta-right {
            color: #475569;
            font-size: 7.5pt;
        }

        /* Force table container and rows to display cleanly when printing */
        .desktop-table-view {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .settlement-table-wrapper {
            display: block !important;
            overflow: visible !important;
            width: 100% !important;
            margin-top: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        .settlement-table {
            display: table !important;
            width: 100% !important;
            border: 1.5px solid #07095a !important;
            border-collapse: collapse !important;
            font-size: 8pt !important;
        }

        .settlement-table thead {
            display: table-header-group !important;
        }

        .settlement-table tbody {
            display: table-row-group !important;
        }

        .settlement-table tfoot {
            display: table-footer-group !important;
        }

        .settlement-table tr {
            display: table-row !important;
            page-break-inside: avoid;
        }

        .settlement-table th {
            display: table-cell !important;
            background: #f1f5f9 !important;
            color: #07095a !important;
            font-weight: 800 !important;
            font-size: 7.8pt !important;
            text-transform: uppercase !important;
            letter-spacing: 0.03em !important;
            border: 1px solid #94a3b8 !important;
            border-bottom: 2px solid #07095a !important;
            padding: 6px 8px !important;
        }

        .settlement-table td {
            display: table-cell !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            padding: 5px 8px !important;
            font-size: 8pt !important;
        }

        .settlement-table tbody tr:nth-child(even) td {
            background-color: #f8fafc !important;
        }

        /* Strictly suppress the Actions column and phantom 8th cell */
        .settlement-table th.col-actions,
        .settlement-table td.col-actions,
        .col-actions,
        .no-print {
            display: none !important;
            width: 0 !important;
            padding: 0 !important;
            border: none !important;
        }

        /* Signatures block */
        .settlement-print-signatures {
            display: block !important;
            page-break-inside: avoid;
            margin-top: 24px;
        }

        .signatures-row {
            display: flex;
            justify-content: space-between;
            padding: 0 20px;
        }

        .signature-block {
            width: 220px;
            text-align: center;
        }

        .signature-line {
            border-bottom: 1.5px solid #07095a;
            height: 28px;
            margin-bottom: 5px;
        }

        .signature-name {
            font-size: 8.5pt;
            font-weight: 700;
            color: #07095a;
        }

        .signature-title {
            font-size: 7.5pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: 600;
        }

        .signature-label {
            font-size: 7pt;
            color: #94a3b8;
            margin-top: 1px;
        }

        .print-audit-footer {
            text-align: center;
            font-size: 7pt;
            color: #94a3b8;
            margin-top: 18px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 5px;
        }
    }
</style>

<div class="settlement-card">
    {{-- Printable Official School Header --}}
    <div class="settlement-print-header">
        <div class="print-header-inner">
            <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="print-header-logo">
            <div class="print-header-text">
                <h1 class="print-school-name">Christ-Centered Academy of Lipa City, Inc.</h1>
                <p class="print-school-sub">Business &amp; Cashiering Office &bull; Daily Payment Transactions &amp; Settlement Ledger</p>
                <p class="print-school-meta">DepEd Recognized Institution &bull; Lipa City, Batangas, Philippines</p>
            </div>
        </div>
        <div class="print-report-meta">
            <div class="print-meta-left">
                <strong>Official Settlement Period:</strong> 
                @if(request('date'))
                    {{ \Carbon\Carbon::parse(request('date'))->format('F d, Y') }}
                @else
                    All Active Records (As of {{ date('F d, Y') }})
                @endif
            </div>
            <div class="print-meta-right">
                <span><strong>Run:</strong> {{ date('M d, Y • h:i A') }}</span>
                <span style="margin: 0 4px;">&bull;</span>
                <span><strong>Cashier:</strong> {{ Auth::user()->name ?? 'Administrator' }}</span>
            </div>
        </div>
    </div>
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner no-print" style="margin-bottom: 24px;">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Cashier Settlement</span>
            </div>
            <h1 class="admin-hero-title">Daily Payment Transactions</h1>
            <p class="admin-hero-subtitle">
                Official cashier turnover, daily reconciliation, OR/AR auditing, and gross collections ledger.
            </p>
        </div>
        <div class="admin-hero-actions">
            <button type="button" onclick="window.print()" class="btn btn-hero-glass btn-sm">
                <i data-lucide="printer" style="color: #ffde1b;"></i> <span>Print Sheet</span>
            </button>
            <a href="{{ route('admin.reports.payments.export') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="file-spreadsheet" style="color: #ffde1b;"></i> <span>Export CSV</span>
            </a>
            <a href="{{ route('admin.payments.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Record Payment</span>
            </a>
        </div>
    </div>

    {{-- Top Settlement KPI Cards --}}
    <div class="settlement-kpi-grid no-print">
        <div class="settlement-kpi-card">
            <div class="kpi-title">Gross Collections</div>
            <div class="kpi-amount">₱{{ number_format($totalAmount, 2) }}</div>
            <small style="color: #64748b; font-size: 0.78rem;">Total of payments received</small>
        </div>

        <div class="settlement-kpi-card kpi-gcash">
            <div class="kpi-title" style="color: #0284c7;">Less: GCash Online</div>
            <div class="kpi-amount" style="color: #0284c7;">₱{{ number_format($gcashAmount, 2) }}</div>
            <small style="color: #64748b; font-size: 0.78rem;">E-wallet non-cash receipts</small>
        </div>

        <div class="settlement-kpi-card kpi-cash">
            <div class="kpi-title" style="color: #059669;">Net Cash on Hand</div>
            <div class="kpi-amount" style="color: #059669;">₱{{ number_format($netCashAmount, 2) }}</div>
            <small style="color: #64748b; font-size: 0.78rem;">Physical cash for turnover/deposit</small>
        </div>

        <div class="settlement-kpi-card kpi-count">
            <div class="kpi-title" style="color: #b45309;">Total Receipts</div>
            <div class="kpi-amount" style="color: #b45309;">{{ $payments->total() }}</div>
            <small style="color: #64748b; font-size: 0.78rem;">Official transaction count</small>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px;" class="settlement-filter-card no-print">
        <form action="{{ route('admin.payments.index') }}" method="GET" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <div style="flex: 2; min-width: 180px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Search Pupil or Receipt #</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. Juan, 9998, Tuition..." style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.86rem;" data-auto-search="true">
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.86rem;" onchange="this.form.submit()">
            </div>

            <div style="flex: 1; min-width: 130px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Grade Level</label>
                <select name="grade_level" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.86rem;" onchange="this.form.submit()">
                    <option value="">All Grades</option>
                    <option value="Kindergarten" {{ request('grade_level') == 'Kindergarten' || request('grade_level') == 'Kinder' ? 'selected' : '' }}>Kinder</option>
                    @for($i = 1; $i <= 6; $i++)
                        <option value="Grade {{ $i }}" {{ request('grade_level') == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div style="flex: 1; min-width: 130px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Payment Mode</label>
                <select name="payment_method" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.86rem;" onchange="this.form.submit()">
                    <option value="">All Modes</option>
                    <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="gcash" {{ request('payment_method') == 'gcash' ? 'selected' : '' }}>GCash</option>
                    <option value="bank_transfer" {{ request('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="check" {{ request('payment_method') == 'check' ? 'selected' : '' }}>Check</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary btn-sm" style="background:#07095a; color:#ffde1b; font-weight:700; height: 35px; padding: 0 14px;">Filter</button>
                @if(request()->hasAny(['search', 'date', 'grade_level', 'payment_method']))
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline btn-sm" style="height: 35px; display: inline-flex; align-items: center;">Clear</a>
                @endif
            </div>
        </form>
    </div>

    @if(session('success'))
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem; font-weight: 600;" class="no-print">
        {{ session('success') }}
    </div>
    @endif

    {{-- Official Cashier Settlement Format Table --}}
    @if($payments->count() > 0)
        <div class="desktop-table-view">
            <div class="settlement-table-wrapper">
                <table class="settlement-table">
                    <thead>
                        <tr>
                            <th class="col-date" style="width: 13%;">Date</th>
                            <th class="col-receipt" style="width: 11%;">Receipt #</th>
                            <th class="col-grade" style="width: 10%;">Grade/Level</th>
                            <th class="col-pupil" style="width: 22%;">Name of Pupil</th>
                            <th class="col-kind" style="width: 20%;">Kind of Payment</th>
                            <th class="col-mode" style="width: 11%;">Payment Mode</th>
                            <th class="col-amount" style="width: 13%;">Total Payment (₱)</th>
                            <th class="col-actions no-print" style="width: 90px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                        @php
                            $student = $payment->student;
                            if ($student) {
                                $middleInit = !empty($student->middle_name) ? ' ' . strtoupper(substr(trim($student->middle_name), 0, 1)) . '.' : '';
                                $first = $student->first_name;
                                $last = $student->last_name;
                                if ($first || $last) {
                                    $pupilName = trim($first . $middleInit . ' ' . $last);
                                } else {
                                    $pupilName = $student->user?->name ?? '—';
                                }
                            } else {
                                $pupilName = '—';
                            }

                            $gradeRaw = $payment->student?->grade_level;
                            if ($gradeRaw) {
                                $gradeFormatted = preg_replace('/^Grade\s*/i', '', $gradeRaw);
                                if (stripos($gradeFormatted, 'Kinder') !== false) {
                                    $gradeFormatted = 'Kinder';
                                }
                            } else {
                                $gradeFormatted = '—';
                            }

                            $kindOfPayment = $payment->remarks ?: ($payment->studentFee?->feeStructure?->name ?? 'Tuition Fee');

                            $mode = strtolower($payment->payment_method ?? 'cash');
                            $modeFormatted = match($mode) {
                                'gcash' => 'GCash',
                                'cash' => 'Cash',
                                'bank_transfer' => 'Bank Transfer',
                                'check' => 'Check',
                                default => ucfirst($mode)
                            };

                            $dateFormatted = $payment->payment_date ? $payment->payment_date->format('M. d, Y') : '—';
                            $receiptFormatted = $payment->or_number ? preg_replace('/^OR-2026-/i', '', $payment->or_number) : '—';
                        @endphp
                        <tr>
                            <td class="col-date">{{ $dateFormatted }}</td>
                            <td class="col-receipt"><strong>{{ $receiptFormatted }}</strong></td>
                            <td class="col-grade">{{ $gradeFormatted }}</td>
                            <td class="col-pupil">{{ $pupilName }}</td>
                            <td class="col-kind">{{ $kindOfPayment }}</td>
                            <td class="col-mode">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.76rem; font-weight: 700; {{ $mode === 'gcash' ? 'background: #e0f2fe; color: #0284c7;' : ($mode === 'bank_transfer' ? 'background: #ede9fe; color: #7c3aed;' : 'background: #ecfdf5; color: #059669;') }}">
                                    {{ $modeFormatted }}
                                </span>
                            </td>
                            <td class="col-amount" style="font-family: 'Courier New', monospace; font-size: 0.95rem; font-weight: 700;">{{ number_format($payment->amount, 2) }}</td>
                            <td class="col-actions no-print">
                                <div style="display: flex; gap: 4px; justify-content: center;">
                                    @if($payment->status === 'posted' || $payment->status === 'pending_verification')
                                    <a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-sm btn-outline-gold" style="padding: 2px 7px; font-size: 0.75rem;" title="Edit Payment">Edit</a>
                                    <button type="button" class="btn btn-sm" style="background: #fee2e2; color: #cf0707; border: 1px solid #fecaca; border-radius: 4px; padding: 2px 7px; font-size: 0.75rem; cursor: pointer;" title="Void Payment" onclick="openVoidModal({{ $payment->id }}, '{{ $payment->or_number ?? $payment->id }}')">Void</button>
                                    @else
                                    <span style="font-size: 0.72rem; color: #94a3b8; padding: 2px 7px; border: 1px solid #e2e8f0; border-radius: 4px;">Voided</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="border-top: 2px solid #07095a;">
                            <td colspan="6" style="text-align: right; font-weight: 700; color: #1e293b; padding-right: 14px; background: #ffffff;">
                                Total Gross Collections (PHP):
                            </td>
                            <td class="col-amount" style="font-family: 'Courier New', monospace; font-weight: 800; font-size: 0.95rem; color: #0f172a; background: #ffffff;">
                                {{ number_format($totalAmount, 2) }}
                            </td>
                            <td class="col-actions no-print"></td>
                        </tr>
                        <tr>
                            <td colspan="6" style="text-align: right; font-weight: 600; color: #0284c7; padding-right: 14px; background: #f0f9ff;">
                                Less: Non-Cash / GCash Payments (PHP):
                            </td>
                            <td class="col-amount" style="font-family: 'Courier New', monospace; font-weight: 700; font-size: 0.95rem; color: #0284c7; background: #f0f9ff;">
                                {{ number_format($gcashAmount, 2) }}
                            </td>
                            <td class="col-actions no-print"></td>
                        </tr>
                        <tr style="border-bottom: 3px double #07095a;">
                            <td colspan="6" style="text-align: right; font-weight: 800; color: #07095a; text-transform: uppercase; letter-spacing: 0.02em; padding-right: 14px; background: #f8fafc;">
                                Net Cash on Hand / Cashier Turnover (PHP):
                            </td>
                            <td class="col-amount" style="font-family: 'Courier New', monospace; font-weight: 900; font-size: 1rem; color: #07095a; background: #f8fafc;">
                                {{ number_format($netCashAmount, 2) }}
                            </td>
                            <td class="col-actions no-print"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Official Signatures for Settlement Print Sheet --}}
        <div class="settlement-print-signatures">
            <div class="signatures-row">
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-name">{{ Auth::user()->name ?? 'Cashiering Officer' }}</div>
                    <div class="signature-title">Cashier / Disbursing Officer</div>
                    <div class="signature-label">Prepared &amp; Certified Correct</div>
                </div>
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-name">Finance &amp; Administration Head</div>
                    <div class="signature-title">School Treasurer / Administrator</div>
                    <div class="signature-label">Received &amp; Verified Correct</div>
                </div>
            </div>
            <div class="print-audit-footer">
                <span>Official Institutional Settlement Record &bull; Christ-Centered Academy of Lipa City, Inc. &bull; Page 1 of 1</span>
            </div>
        </div>

        {{-- Mobile Cards View (< 768px) --}}
        <div class="mobile-cards-view no-print" style="margin-top: 14px;">
            {{-- Mobile Summary Highlights --}}
            <div style="background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; border-radius: 14px; padding: 16px; margin-bottom: 6px;">
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #ffde1b; letter-spacing: 0.05em;">Settlement Summary</div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px; text-align: center;">
                    <div>
                        <div style="font-size: 0.65rem; color: rgba(255,255,255,0.7); text-transform: uppercase;">Total</div>
                        <div style="font-family: var(--font-heading); font-size: 0.98rem; font-weight: 800; color: #ffffff;">₱{{ number_format($totalAmount) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.65rem; color: rgba(255,255,255,0.7); text-transform: uppercase;">GCash</div>
                        <div style="font-family: var(--font-heading); font-size: 0.98rem; font-weight: 800; color: #38bdf8;">₱{{ number_format($gcashAmount) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 0.65rem; color: rgba(255,255,255,0.7); text-transform: uppercase;">Net Cash</div>
                        <div style="font-family: var(--font-heading); font-size: 0.98rem; font-weight: 800; color: #ffde1b;">₱{{ number_format($netCashAmount) }}</div>
                    </div>
                </div>
            </div>

            @foreach($payments as $payment)
            @php
                $student = $payment->student;
                if ($student) {
                    $middleInit = !empty($student->middle_name) ? ' ' . strtoupper(substr(trim($student->middle_name), 0, 1)) . '.' : '';
                    $first = $student->first_name;
                    $last = $student->last_name;
                    $pupilName = ($first || $last) ? trim($first . $middleInit . ' ' . $last) : ($student->user?->name ?? '—');
                } else {
                    $pupilName = '—';
                }

                $gradeRaw = $payment->student?->grade_level;
                $gradeFormatted = $gradeRaw ? preg_replace('/^Grade\s*/i', '', $gradeRaw) : '—';
                $kindOfPayment = $payment->remarks ?: ($payment->studentFee?->feeStructure?->name ?? 'Tuition Fee');
                $mode = strtolower($payment->payment_method ?? 'cash');
                $dateFormatted = $payment->payment_date ? $payment->payment_date->format('M. d, Y') : '—';
                $receiptFormatted = $payment->or_number ? preg_replace('/^OR-2026-/i', '', $payment->or_number) : '—';
            @endphp
            <div class="portal-card-record">
                <div class="portal-card-record-header">
                    <div style="min-width: 0;">
                        <div class="portal-card-record-title">{{ $pupilName }}</div>
                        <div class="portal-card-record-sub">
                            Grade {{ $gradeFormatted }} &bull; {{ $dateFormatted }}
                        </div>
                    </div>
                    <div>
                        <div style="font-family: var(--font-heading); font-size: 1.1rem; font-weight: 900; color: #07095a; text-align: right;">
                            ₱{{ number_format($payment->amount, 2) }}
                        </div>
                    </div>
                </div>

                <div class="portal-card-record-grid">
                    <div class="portal-card-record-item">
                        <span class="portal-card-record-label">Receipt # (OR)</span>
                        <span class="portal-card-record-value" style="font-family: monospace;">{{ $receiptFormatted }}</span>
                    </div>
                    <div class="portal-card-record-item">
                        <span class="portal-card-record-label">Payment Mode</span>
                        <span class="portal-card-record-value">
                            @if($mode === 'gcash')
                                <span class="admin-badge badge-navy" style="font-size: 0.7rem;">GCash</span>
                            @else
                                <span class="admin-badge badge-success" style="font-size: 0.7rem;">{{ ucfirst($mode) }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="portal-card-record-item full-width">
                        <span class="portal-card-record-label">Kind of Payment</span>
                        <span class="portal-card-record-value" style="font-size: 0.84rem;">{{ $kindOfPayment }}</span>
                    </div>
                </div>

                <div class="portal-card-record-actions">
                    @if($payment->status === 'posted' || $payment->status === 'pending_verification')
                    <a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-outline btn-sm" style="flex: 1; min-height: 38px;">
                        <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit
                    </a>
                    <button type="button" class="btn btn-outline btn-sm" style="color: #cf0707; border-color: #fecaca; min-height: 38px; padding: 0 14px;" title="Void Payment" onclick="openVoidModal({{ $payment->id }}, '{{ $payment->or_number ?? $payment->id }}')">
                        <i data-lucide="x-circle" style="width: 14px; height: 14px;"></i>
                    </button>
                    @else
                    <span class="btn btn-outline btn-sm" style="color: #94a3b8; border-color: #e2e8f0; min-height: 38px; padding: 0 14px; cursor: default;">
                        <i data-lucide="ban" style="width: 14px; height: 14px;"></i> Voided
                    </span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;" class="pagination-container no-print">
            <div style="font-size: 0.85rem; color: #64748b;">
                Showing <strong>{{ $payments->firstItem() }}</strong> to <strong>{{ $payments->lastItem() }}</strong> of <strong>{{ $payments->total() }}</strong> transactions
            </div>
            <div>
                {{ $payments->links() }}
            </div>
        </div>
    @else
        <div style="text-align: center; padding: 48px 20px; background: #f8fafc; border-radius: 10px; border: 1px dashed #cbd5e1; margin-top: 16px;">
            <p style="font-size: 2.2rem; margin-bottom: 8px;">💳</p>
            <h4 style="margin: 0 0 4px; color: #07095a;">No payment transactions found</h4>
            <p style="color: #64748b; font-size: 0.88rem; margin: 0 0 16px;">No transactions match your current search or date filter.</p>
            <a href="{{ route('admin.payments.create') }}" class="btn btn-navy btn-sm" style="background:#07095a; color:#ffde1b; font-weight:700;">Record New Payment</a>
        </div>
    @endif
</div>

{{-- Void Payment Modal --}}
<div id="voidPaymentModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.45); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px 28px; max-width:460px; width:90%; box-shadow:0 20px 60px rgba(0,0,0,0.25);">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px;">
            <div style="width:42px; height:42px; border-radius:50%; background:#fee2e2; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg width="20" height="20" fill="none" stroke="#cf0707" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
            <div>
                <h4 style="margin:0; font-size:1rem; color:#1e293b; font-weight:700;">Void Payment Transaction</h4>
                <p style="margin:4px 0 0; font-size:0.82rem; color:#64748b;">OR #<span id="voidModalOrNumber"></span></p>
            </div>
        </div>
        <p style="font-size:0.875rem; color:#475569; margin:0 0 16px;">
            This action <strong>will not delete</strong> the transaction. It will be flagged as <strong>Voided</strong> in the audit ledger and all balances will be restored.
        </p>
        <form id="voidPaymentForm" method="POST" style="margin:0;">
            @csrf
            @method('DELETE')
            <div style="margin-bottom:14px;">
                <label style="font-size:0.82rem; font-weight:700; color:#374151; display:block; margin-bottom:6px;">
                    Void Justification Reason <span style="color:#cf0707;">*</span>
                </label>
                <textarea name="reason" rows="3" required placeholder="e.g. Incorrect amount entered, duplicate receipt, payment cancelled by parent..."
                    style="width:100%; border:1px solid #d1d5db; border-radius:8px; padding:10px 12px; font-size:0.875rem; color:#1e293b; resize:vertical; box-sizing:border-box;"></textarea>
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="closeVoidModal()" style="padding:9px 20px; border-radius:8px; border:1px solid #d1d5db; background:#f8fafc; color:#374151; font-size:0.875rem; cursor:pointer; font-weight:600;">Cancel</button>
                <button type="submit" style="padding:9px 20px; border-radius:8px; border:none; background:#cf0707; color:#fff; font-size:0.875rem; cursor:pointer; font-weight:700;">Confirm Void</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openVoidModal(paymentId, orNumber) {
    document.getElementById('voidModalOrNumber').textContent = orNumber;
    document.getElementById('voidPaymentForm').action = '/admin/payments/' + paymentId;
    document.getElementById('voidPaymentModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeVoidModal() {
    document.getElementById('voidPaymentModal').style.display = 'none';
    document.body.style.overflow = '';
    document.getElementById('voidPaymentModal').querySelector('textarea').value = '';
}
document.getElementById('voidPaymentModal').addEventListener('click', function(e) {
    if (e.target === this) closeVoidModal();
});
</script>
@endpush

@endsection
