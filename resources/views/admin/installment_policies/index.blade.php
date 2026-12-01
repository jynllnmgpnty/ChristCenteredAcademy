@extends('layouts.dashboard')

@section('title', 'Installment Policies - Finance Administration')
@section('page_title', 'Installment Policies & Payment Schemes')

@section('content')
<style>
    /* =========================================================
       INSTALLMENT POLICIES & SCHEMES — CCA ENTERPRISE DESIGN SYSTEM
       ========================================================= */
    .installment-hero {
        background: linear-gradient(135deg, #07095a 0%, #143a91 60%, #030443 100%);
        border-radius: 20px;
        padding: clamp(22px, 3vw, 30px);
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.15);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }
    .installment-hero::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.22) 0%, transparent 70%);
        pointer-events: none;
    }
    .installment-hero::after {
        content: '';
        position: absolute;
        bottom: -50px;
        left: 25%;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(207, 7, 7, 0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .installment-hero-copy {
        position: relative;
        z-index: 2;
        max-width: 620px;
    }
    .installment-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 222, 27, 0.15);
        border: 1px solid rgba(255, 222, 27, 0.35);
        padding: 4px 12px;
        border-radius: 999px;
        margin-bottom: 10px;
        width: fit-content;
    }
    .installment-hero-badge span.dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ffde1b;
        display: inline-block;
        box-shadow: 0 0 8px #ffde1b;
    }
    .installment-hero-badge span.text {
        color: #ffde1b;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .installment-hero-title {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: clamp(1.4rem, 2.4vw, 1.85rem);
        font-weight: 900;
        margin: 0 0 8px 0;
        color: #ffffff;
        letter-spacing: -0.02em;
    }
    .installment-hero-subtitle {
        margin: 0;
        font-size: 0.88rem;
        color: #e2e8f0;
        line-height: 1.5;
    }
    .installment-hero-actions {
        position: relative;
        z-index: 2;
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    /* KPI Metrics Grid */
    .installment-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }
    .installment-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .installment-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
    }
    .installment-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .installment-kpi-icon.navy { background: rgba(7, 9, 90, 0.08); color: #07095a; }
    .installment-kpi-icon.gold { background: rgba(244, 208, 63, 0.18); color: #b45309; }
    .installment-kpi-icon.green { background: rgba(22, 163, 74, 0.12); color: #166534; }
    .installment-kpi-icon.blue { background: rgba(30, 64, 175, 0.1); color: #1e40af; }
    .installment-kpi-val {
        font-size: 1.45rem;
        font-weight: 900;
        color: #07095a;
        line-height: 1.2;
        font-family: var(--font-heading, sans-serif);
    }
    .installment-kpi-label {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 2px;
    }
    .installment-kpi-sub {
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: 500;
    }

    /* Filter Toolbar */
    .installment-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 20px;
        margin-bottom: 24px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .installment-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
        min-width: 260px;
        flex: 1;
        max-width: 380px;
    }
    .installment-search-wrap svg,
    .installment-search-wrap i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        width: 16px;
        height: 16px;
        pointer-events: none;
        z-index: 2;
    }
    .installment-search-input {
        width: 100%;
        height: 40px;
        padding: 0 14px 0 38px !important;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.85rem;
        background: #f8fafc;
        transition: all 0.2s;
        box-sizing: border-box;
    }
    .installment-search-input:focus {
        background: #ffffff;
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
    }
    .admin-select-pill {
        height: 40px;
        padding: 0 34px 0 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-weight: 700;
        color: #07095a;
        background: #ffffff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2307095a' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center;
        appearance: none;
        -webkit-appearance: none;
        cursor: pointer;
        font-size: 0.84rem;
        box-sizing: border-box;
        transition: all 0.2s ease;
    }
    .admin-select-pill:focus {
        outline: none;
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
    }

    /* Modern Table Card */
    .installment-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        margin-bottom: 24px;
    }
    .table-header-bar {
        padding: 16px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        border-bottom: 1.5px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .installment-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.86rem;
    }
    .installment-table thead tr {
        background: #f8fafc;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .installment-table th {
        padding: 11px 12px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        white-space: nowrap;
    }
    .installment-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #334155;
    }
    .installment-table tr:hover td {
        background: #fafcff;
    }

    /* Chips & Badges */
    .grade-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        padding: 4px 9px;
        border-radius: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .scheme-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .scheme-badge.installment {
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }
    .scheme-badge.full_payment {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }
    .term-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #e2e8f0;
        padding: 4px 9px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .badge-calculated {
        display: inline-block;
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }
    .status-pill.active { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .status-pill.inactive { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
    .status-pill span.dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

    .policy-notes-snippet {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        font-size: 0.74rem;
        color: #64748b;
        line-height: 1.35;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 3px 8px;
        border-radius: 6px;
        max-width: 380px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .policy-notes-snippet span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* =========================================================
       CCA UNIFIED ENTERPRISE ACTION BUTTON SYSTEM
       ========================================================= */
    .cca-action-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        justify-content: flex-end;
        white-space: nowrap;
    }
    .cca-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 32px;
        padding: 0 11px;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        line-height: 1;
        transition: all 0.18s ease;
        border: 1px solid transparent;
        cursor: pointer;
        white-space: nowrap;
        box-sizing: border-box;
        font-family: inherit;
    }
    .cca-action-btn svg,
    .cca-action-btn i {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }
    .cca-action-btn.edit {
        background: #eff6ff;
        color: #1e40af;
        border-color: #bfdbfe;
    }
    .cca-action-btn.edit:hover {
        background: #1e40af;
        color: #ffffff;
        border-color: #1e40af;
        box-shadow: 0 2px 6px rgba(30, 64, 175, 0.25);
        transform: translateY(-1px);
    }
    .cca-action-btn.danger {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    .cca-action-btn.danger:hover {
        background: #b91c1c;
        color: #ffffff;
        border-color: #b91c1c;
        box-shadow: 0 2px 6px rgba(185, 28, 28, 0.25);
        transform: translateY(-1px);
    }
    .cca-action-btn.view {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }
    .cca-action-btn.view:hover {
        background: #15803d;
        color: #ffffff;
        border-color: #15803d;
        box-shadow: 0 2px 6px rgba(21, 128, 61, 0.25);
        transform: translateY(-1px);
    }

    /* Policy Guidelines Card */
    .guidelines-card {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px 26px;
        margin-top: 10px;
    }

    @media (max-width: 1024px) {
        .installment-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .installment-kpi-grid { grid-template-columns: 1fr; }
        .installment-hero { padding: 18px; }
        .installment-toolbar { flex-direction: column; align-items: stretch; }
        .installment-search-wrap { max-width: 100%; }
    }
</style>

@php
    $totalCount = $policies->count();
    $activeCount = $policies->where('is_active', true)->count();
    $gradesCount = $policies->pluck('grade_level')->unique()->count();
    $avgMonthly = $policies->where('monthly_tuition_fee', '>', 0)->avg('monthly_tuition_fee') ?: 0;
@endphp

{{-- 1. Modern Glowing Admin Hero Banner --}}
<div class="installment-hero">
    <div class="installment-hero-copy">
        <div class="installment-hero-badge">
            <span class="dot"></span>
            <span class="text">Tuition Installments &amp; Schedules</span>
        </div>
        <h1 class="installment-hero-title">Installment Policies &amp; Schemes</h1>
        <p class="installment-hero-subtitle">
            Configure institutional payment schemes, downpayment minimums, 10-month tuition installments, and monthly due schedules per grade level.
        </p>
    </div>
    <div class="admin-hero-actions installment-hero-actions">
        <a href="{{ route('admin.fees.index') }}" class="btn btn-hero-glass btn-sm">
            <i data-lucide="layers" style="color: #ffde1b;"></i>
            <span>Fee Structures</span>
        </a>
        <a href="{{ route('admin.billing.index') }}" class="btn btn-hero-glass btn-sm">
            <i data-lucide="calculator" style="color: #ffde1b;"></i>
            <span>Ledger Simulator</span>
        </a>
        <a href="{{ route('admin.installment-policies.create') }}" class="btn btn-hero-gold btn-sm">
            <i data-lucide="plus-circle"></i>
            <span>Create Policy</span>
        </a>
    </div>
</div>

{{-- 2. Flash Feedback Banners --}}
@if(session('success'))
    <div class="alert alert-success" style="margin-bottom: 20px; padding: 14px 18px; border-radius: 10px; background: #dcfce7; color: #166534; font-weight: 700; display: flex; align-items: center; gap: 10px; border: 1px solid #bbf7d0;">
        <i data-lucide="check-circle-2" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 20px; padding: 14px 18px; border-radius: 10px; background: #fee2e2; color: #991b1b; font-weight: 700; display: flex; align-items: center; gap: 10px; border: 1px solid #fecaca;">
        <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

{{-- 3. KPI Metrics Overview --}}
<div class="installment-kpi-grid">
    <div class="installment-kpi-card">
        <div class="installment-kpi-icon navy">
            <i data-lucide="clipboard-list" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="installment-kpi-label">Total Policies</div>
            <div class="installment-kpi-val">{{ $totalCount }}</div>
            <div class="installment-kpi-sub">Across all levels</div>
        </div>
    </div>

    <div class="installment-kpi-card">
        <div class="installment-kpi-icon green">
            <i data-lucide="check-check" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="installment-kpi-label">Active Schemes</div>
            <div class="installment-kpi-val">{{ $activeCount }}</div>
            <div class="installment-kpi-sub">{{ $totalCount > 0 ? round(($activeCount / $totalCount) * 100) : 0 }}% active in SIS</div>
        </div>
    </div>

    <div class="installment-kpi-card">
        <div class="installment-kpi-icon blue">
            <i data-lucide="graduation-cap" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="installment-kpi-label">Grade Levels</div>
            <div class="installment-kpi-val">{{ $gradesCount }}</div>
            <div class="installment-kpi-sub">Kinder to Grade 6</div>
        </div>
    </div>

    <div class="installment-kpi-card">
        <div class="installment-kpi-icon gold">
            <i data-lucide="calendar-clock" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="installment-kpi-label">Standard Model</div>
            <div class="installment-kpi-val" style="font-size: 1.15rem;">10 Months</div>
            <div class="installment-kpi-sub">Due every 15th (Jun–Mar)</div>
        </div>
    </div>
</div>

{{-- 4. Interactive Toolbar & Filters --}}
<div class="installment-toolbar">
    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; flex: 1;">
        <form method="GET" action="{{ route('admin.installment-policies.index') }}" style="display: flex; gap: 8px; align-items: center; margin: 0;">
            <label style="font-weight: 800; color: #07095a; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.03em; white-space: nowrap;">Academic Year:</label>
            <select name="school_year_id" onchange="this.form.submit()" class="admin-select-pill">
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ $selectedYearId == $sy->id ? 'selected' : '' }}>
                        {{ $sy->name ?? $sy->year_code }} {{ $sy->is_current ? '★ (Current SY)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>

        <div class="installment-search-wrap">
            <i data-lucide="search"></i>
            <input type="text" id="policy-quick-search" placeholder="Filter by policy name or grade..." class="installment-search-input" onkeyup="filterInstallmentPolicies()">
        </div>
    </div>
</div>

{{-- 5. Main Policies Data Table --}}
<div class="installment-table-card">
    <div class="table-header-bar">
        <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Standard Installment Schemes</h3>
            <p style="margin: 2px 0 0; font-size: 0.78rem; color: #64748b;">Grade-level payment breakdowns, downpayment requirements, and monthly tranches.</p>
        </div>
        <div style="font-size: 0.82rem; color: #64748b; font-weight: 600; white-space: nowrap;">
            Showing <span id="policy-count-display">{{ $policies->count() }}</span> policies
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="installment-table" id="installment-policies-table">
            <thead>
                <tr>
                    <th style="width: 100px;">Grade Level</th>
                    <th>Policy Title &amp; Details</th>
                    <th style="width: 95px;">Scheme</th>
                    <th style="width: 115px; text-align: right;">Downpayment</th>
                    <th style="width: 120px; text-align: right;">Monthly Tuition</th>
                    <th style="width: 110px; text-align: center;">Installments</th>
                    <th style="width: 95px; text-align: center;">Due Schedule</th>
                    <th style="width: 85px; text-align: center;">Status</th>
                    <th style="width: 150px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($policies as $p)
                <tr class="policy-row" data-search-target="{{ strtolower($p->grade_level . ' ' . $p->name . ' ' . $p->payment_scheme) }}">
                    <td>
                        <span class="grade-chip">
                            <i data-lucide="bookmark" style="width: 11px; height: 11px;"></i>
                            <span>{{ $p->grade_level }}</span>
                        </span>
                    </td>
                    <td>
                        <strong style="color: #07095a; font-size: 0.92rem; display: block; font-weight: 800; line-height: 1.3;">{{ $p->name }}</strong>
                        @if($p->notes)
                            <div class="policy-notes-snippet" title="{{ $p->notes }}">
                                <i data-lucide="info" style="width: 12px; height: 12px; flex-shrink: 0; color: #0284c7;"></i>
                                <span>{{ Str::limit($p->notes, 80) }}</span>
                            </div>
                        @endif
                    </td>
                    <td>
                        <span class="scheme-badge {{ $p->payment_scheme }}">
                            {{ str_replace('_', ' ', $p->payment_scheme) }}
                        </span>
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: 800; font-size: 0.92rem; color: #07095a; white-space: nowrap;">
                        ₱{{ number_format($p->downpayment_amount, 2) }}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: 900; font-size: 0.95rem; color: #166534; white-space: nowrap;">
                        @if($p->monthly_tuition_fee > 0)
                            ₱{{ number_format($p->monthly_tuition_fee, 2) }}
                        @else
                            <span class="badge-calculated">Auto-Calculated</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        <span class="term-chip">
                            <i data-lucide="calendar" style="width: 12px; height: 12px; color: #07095a;"></i>
                            <span>{{ $p->number_of_installments }} {{ ucfirst($p->frequency) }}</span>
                        </span>
                    </td>
                    <td style="text-align: center; white-space: nowrap;">
                        <span class="term-chip" style="color: #475569;">
                            <i data-lucide="clock" style="width: 11px; height: 11px; color: #07095a;"></i>
                            <span>Every {{ $p->due_day_of_month }}th</span>
                        </span>
                    </td>
                    <td style="text-align: center;">
                        @if($p->is_active)
                            <span class="status-pill active">
                                <span class="dot"></span>
                                <span>Active</span>
                            </span>
                        @else
                            <span class="status-pill inactive">
                                <span class="dot"></span>
                                <span>Inactive</span>
                            </span>
                        @endif
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="cca-action-group">
                            <a href="{{ route('admin.installment-policies.edit', $p) }}" class="cca-action-btn edit" title="Edit Policy">
                                <i data-lucide="edit-3"></i>
                                <span>Edit</span>
                            </a>
                            <form action="{{ route('admin.installment-policies.destroy', $p) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete policy: {{ $p->name }}? This will not affect already posted installments.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cca-action-btn danger" title="Delete Policy">
                                    <i data-lucide="trash-2"></i>
                                    <span>Delete</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <tr id="no-filter-match-row" style="display: none;">
                    <td colspan="9" style="padding: 40px 20px; text-align: center; color: #64748b;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;">
                            <i data-lucide="search-x" style="width: 28px; height: 28px; color: #94a3b8;"></i>
                            <div style="font-weight: 700; color: #07095a; font-size: 0.95rem;">No Matching Installment Policies</div>
                            <div style="font-size: 0.8rem; color: #64748b;">Try adjusting your search query or grade level filter.</div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr id="empty-state-row">
                    <td colspan="9" style="padding: 50px 20px; text-align: center; color: #64748b;">
                        <div style="width: 64px; height: 64px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px auto; color: #94a3b8;">
                            <i data-lucide="calendar-x" style="width: 32px; height: 32px;"></i>
                        </div>
                        <h4 style="margin: 0 0 6px 0; color: #07095a; font-weight: 800; font-size: 1.1rem;">No Installment Policies Configured</h4>
                        <p style="margin: 0 0 16px 0; font-size: 0.85rem; color: #64748b; max-width: 420px; margin-left: auto; margin-right: auto;">
                            No payment schemes or installment policies have been defined for this academic year yet. Click below to add the standard 10-month plan.
                        </p>
                        <a href="{{ route('admin.installment-policies.create') }}" class="btn btn-navy" style="font-weight: 700; font-size: 0.85rem; text-decoration: none; padding: 9px 18px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px;">
                            <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i>
                            <span>Create First Policy</span>
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- 6. Official Institutional Policy Reference Card --}}
<div class="guidelines-card">
    <div style="display: flex; align-items: flex-start; gap: 16px;">
        <div style="width: 42px; height: 42px; border-radius: 10px; background: #07095a; color: #ffde1b; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);">
            <i data-lucide="info" style="width: 22px; height: 22px;"></i>
        </div>
        <div>
            <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 900; font-size: 1rem;">Official Christ-Centered Academy Installment Guidelines</h4>
            <p style="margin: 0 0 10px 0; font-size: 0.84rem; color: #475569; line-height: 1.5;">
                Under official CCALCI finance guidelines, institutional payment plans adhere to the following standard breakdown:
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; margin-top: 10px;">
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 14px;">
                    <div style="font-weight: 800; font-size: 0.8rem; color: #07095a; margin-bottom: 3px;">1. Downpayment (Upon Enrollment)</div>
                    <div style="font-size: 0.76rem; color: #64748b;">Downpayment is paid during enrollment/registration to activate the student's SIS portal status.</div>
                </div>
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 14px;">
                    <div style="font-weight: 800; font-size: 0.8rem; color: #07095a; margin-bottom: 3px;">2. 10 Monthly Tuition Tranches</div>
                    <div style="font-size: 0.76rem; color: #64748b;">Remaining tuition is divided across 10 equal monthly installments due on the <strong>15th of each month</strong> (June to March).</div>
                </div>
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 14px;">
                    <div style="font-weight: 800; font-size: 0.8rem; color: #07095a; margin-bottom: 3px;">3. Other School Fees (OSF)</div>
                    <div style="font-size: 0.76rem; color: #64748b;">OSF is collected in 4 designated schedules (Upon Enrollment, June 30, July 31, and August 31).</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function filterInstallmentPolicies() {
        const query = document.getElementById('policy-quick-search').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.policy-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const target = row.getAttribute('data-search-target') || '';
            if (target.includes(query)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const counter = document.getElementById('policy-count-display');
        if (counter) counter.textContent = visibleCount;

        const noMatchRow = document.getElementById('no-filter-match-row');
        if (noMatchRow) {
            noMatchRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
            if (window.lucide) lucide.createIcons();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
@endsection
