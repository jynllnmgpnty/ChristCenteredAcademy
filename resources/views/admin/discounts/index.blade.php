@extends('layouts.dashboard')

@section('title', 'Discount Policies & Subsidies - Finance Administration')
@section('page_title', 'Discount Policy Management')

@section('content')
<style>
    /* =========================================================
       DISCOUNT POLICY MANAGEMENT — CCA ENTERPRISE DESIGN SYSTEM
       ========================================================= */
    .discount-hero {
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
    .discount-hero::before {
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
    .discount-hero::after {
        content: '';
        position: absolute;
        bottom: -50px;
        left: 28%;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(22, 163, 74, 0.18) 0%, transparent 70%);
        pointer-events: none;
    }
    .discount-hero-copy {
        position: relative;
        z-index: 2;
        max-width: 640px;
    }
    .discount-hero-badge {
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
    .discount-hero-badge span.dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ffde1b;
        display: inline-block;
        box-shadow: 0 0 8px #ffde1b;
    }
    .discount-hero-badge span.text {
        color: #ffde1b;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .discount-hero-title {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: clamp(1.4rem, 2.4vw, 1.85rem);
        font-weight: 900;
        margin: 0 0 8px 0;
        color: #ffffff;
        letter-spacing: -0.02em;
    }
    .discount-hero-subtitle {
        margin: 0;
        font-size: 0.88rem;
        color: #e2e8f0;
        line-height: 1.5;
    }
    .discount-hero-actions {
        position: relative;
        z-index: 2;
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    /* KPI Metrics Grid */
    .discount-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }
    .discount-kpi-card {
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
    .discount-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
    }
    .discount-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .discount-kpi-icon.navy { background: rgba(7, 9, 90, 0.08); color: #07095a; }
    .discount-kpi-icon.gold { background: rgba(244, 208, 63, 0.18); color: #b45309; }
    .discount-kpi-icon.green { background: rgba(22, 163, 74, 0.12); color: #166534; }
    .discount-kpi-icon.purple { background: rgba(147, 51, 234, 0.1); color: #7e22ce; }
    .discount-kpi-val {
        font-size: 1.45rem;
        font-weight: 900;
        color: #07095a;
        line-height: 1.2;
        font-family: var(--font-heading, sans-serif);
    }
    .discount-kpi-label {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 2px;
    }
    .discount-kpi-sub {
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: 500;
    }

    /* Filter Toolbar */
    .discount-toolbar {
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
    .discount-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
        min-width: 260px;
        flex: 1;
        max-width: 360px;
    }
    .discount-search-wrap svg,
    .discount-search-wrap i {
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
    .discount-search-input {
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
    .discount-search-input:focus {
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
    .discount-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        margin-bottom: 28px;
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
    .discount-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.86rem;
    }
    .discount-table thead tr {
        background: #f8fafc;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .discount-table th {
        padding: 12px 14px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        white-space: nowrap;
    }
    .discount-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #334155;
    }
    .discount-table tr:hover td {
        background: #fafcff;
    }

    /* Badges & Chips */
    .value-chip-pct {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #e0e7ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
        padding: 4px 10px;
        border-radius: 8px;
        font-weight: 800;
        font-size: 0.82rem;
        white-space: nowrap;
    }
    .value-chip-fixed {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
        padding: 4px 10px;
        border-radius: 8px;
        font-weight: 800;
        font-size: 0.82rem;
        font-family: monospace;
        white-space: nowrap;
    }
    .category-chip {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .code-pill {
        display: inline-block;
        font-family: monospace;
        background: #f8fafc;
        color: #07095a;
        border: 1px solid #cbd5e1;
        padding: 3px 8px;
        border-radius: 6px;
        font-weight: 800;
        font-size: 0.8rem;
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
        background: #eff6ff;
        color: #1e40af;
        border-color: #bfdbfe;
    }
    .cca-action-btn.view:hover {
        background: #1e40af;
        color: #ffffff;
        border-color: #1e40af;
        box-shadow: 0 2px 6px rgba(30, 64, 175, 0.25);
        transform: translateY(-1px);
    }

    @media (max-width: 1024px) {
        .discount-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .discount-kpi-grid { grid-template-columns: 1fr; }
        .discount-hero { padding: 18px; }
        .discount-toolbar { flex-direction: column; align-items: stretch; }
        .discount-search-wrap { max-width: 100%; }
    }
</style>

@php
    $activePoliciesCount = \App\Models\Discount::where('is_active', true)->count();
    $totalSubsidized = \App\Models\StudentDiscount::distinct('student_id')->count('student_id');
    $totalSavings = \App\Models\StudentDiscount::sum('calculated_amount') ?: 0;
    $specialTiersCount = \App\Models\Discount::whereIn('name', ['2nd Child Discount', '3rd Child Discount', 'Pastoral Privilege', 'Teacher Dependent'])->count();
@endphp

{{-- 1. Modern Glowing Admin Hero Banner --}}
<div class="discount-hero">
    <div class="discount-hero-copy">
        <div class="discount-hero-badge">
            <span class="dot"></span>
            <span class="text">Tuition Discounts &amp; Subsidies</span>
        </div>
        <h1 class="discount-hero-title">Discount Policy Management</h1>
        <p class="discount-hero-subtitle">
            Configure institutional discount policies (2nd child sibling tiers, pastoral reductions, academic scholarships, and early bird OSF deductions) applied to student accounting ledgers.
        </p>
    </div>
    <div class="admin-hero-actions discount-hero-actions">
        <a href="{{ route('admin.fees.index') }}" class="btn btn-hero-glass btn-sm">
            <i data-lucide="layers" style="color: #ffde1b;"></i>
            <span>Fee Structures</span>
        </a>
        <a href="{{ route('admin.billing.index') }}" class="btn btn-hero-glass btn-sm">
            <i data-lucide="calculator" style="color: #ffde1b;"></i>
            <span>Billing &amp; Balances</span>
        </a>
        <a href="{{ route('admin.discounts.create') }}" class="btn btn-hero-gold btn-sm">
            <i data-lucide="plus-circle"></i>
            <span>Create Discount Policy</span>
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
<div class="discount-kpi-grid">
    <div class="discount-kpi-card">
        <div class="discount-kpi-icon navy">
            <i data-lucide="badge-percent" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="discount-kpi-label">Active Policies</div>
            <div class="discount-kpi-val">{{ $activePoliciesCount }}</div>
            <div class="discount-kpi-sub">Out of {{ $discounts->total() }} defined</div>
        </div>
    </div>

    <div class="discount-kpi-card">
        <div class="discount-kpi-icon green">
            <i data-lucide="users" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="discount-kpi-label">Subsidized Students</div>
            <div class="discount-kpi-val">{{ $totalSubsidized }}</div>
            <div class="discount-kpi-sub">Active in SIS Ledgers</div>
        </div>
    </div>

    <div class="discount-kpi-card">
        <div class="discount-kpi-icon gold">
            <i data-lucide="coins" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="discount-kpi-label">Financial Relief</div>
            <div class="discount-kpi-val" style="font-size: 1.25rem;">₱{{ number_format($totalSavings, 2) }}</div>
            <div class="discount-kpi-sub">Total deductions awarded</div>
        </div>
    </div>

    <div class="discount-kpi-card">
        <div class="discount-kpi-icon purple">
            <i data-lucide="award" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <div class="discount-kpi-label">Special Programs</div>
            <div class="discount-kpi-val">{{ $specialTiersCount }}</div>
            <div class="discount-kpi-sub">Sibling, Pastoral &amp; Early Bird</div>
        </div>
    </div>
</div>

{{-- 4. Interactive Toolbar & Filters --}}
<div class="discount-toolbar">
    <form method="GET" action="{{ route('admin.discounts.index') }}" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin: 0; flex: 1;">
        <select name="school_year_id" onchange="this.form.submit()" class="admin-select-pill">
            <option value="">All Academic Years</option>
            @foreach($schoolYears as $sy)
                <option value="{{ $sy->id }}" {{ request('school_year_id') == $sy->id ? 'selected' : '' }}>
                    {{ $sy->name ?? $sy->year_code }} {{ $sy->is_current ? '★ (Current)' : '' }}
                </option>
            @endforeach
        </select>

        <select name="type" onchange="this.form.submit()" class="admin-select-pill">
            <option value="">All Types</option>
            <option value="percentage" {{ request('type') == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
            <option value="fixed_amount" {{ request('type') == 'fixed_amount' ? 'selected' : '' }}>Fixed Amount (₱)</option>
        </select>

        <select name="category" onchange="this.form.submit()" class="admin-select-pill">
            <option value="">All Categories</option>
            <option value="Tuition" {{ request('category') == 'Tuition' ? 'selected' : '' }}>Tuition Fee</option>
            <option value="OSF" {{ request('category') == 'OSF' ? 'selected' : '' }}>Operational Service Fee (OSF)</option>
            <option value="Activity Fee" {{ request('category') == 'Activity Fee' ? 'selected' : '' }}>Activity Fee</option>
            <option value="Robotics" {{ request('category') == 'Robotics' ? 'selected' : '' }}>Robotics</option>
            <option value="Uniforms" {{ request('category') == 'Uniforms' ? 'selected' : '' }}>Uniforms</option>
            <option value="Total" {{ request('category') == 'Total' ? 'selected' : '' }}>Total Assessment (Excl. Books)</option>
        </select>

        @if(request()->hasAny(['school_year_id', 'type', 'category']))
            <a href="{{ route('admin.discounts.index') }}" class="btn" style="background: #f1f5f9; color: #475569; height: 40px; padding: 0 14px; border-radius: 10px; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; border: 1.5px solid #cbd5e1; box-sizing: border-box;">
                <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                <span>Reset</span>
            </a>
        @endif
    </form>

    <div class="discount-search-wrap">
        <i data-lucide="search"></i>
        <input type="text" id="discount-quick-search" placeholder="Filter policies or codes..." class="discount-search-input" onkeyup="filterDiscountPolicies()">
    </div>
</div>

{{-- 5. Main Active Policies Table Card --}}
<div class="discount-table-card">
    <div class="table-header-bar">
        <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Standard Institutional Policies</h3>
            <p style="margin: 2px 0 0; font-size: 0.78rem; color: #64748b;">Policies configured and available for student fee assessment.</p>
        </div>
        <div style="font-size: 0.82rem; color: #64748b; font-weight: 600; white-space: nowrap;">
            Showing <span id="discount-count-display">{{ $discounts->count() }}</span> of {{ $discounts->total() }} policies
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="discount-table" id="discounts-table">
            <thead>
                <tr>
                    <th style="min-width: 240px;">Policy Name &amp; Terms</th>
                    <th style="width: 110px;">Code</th>
                    <th style="width: 130px;">Discount Value</th>
                    <th style="min-width: 160px;">Applies To Category</th>
                    <th style="width: 110px; text-align: center;">Combinable</th>
                    <th style="width: 90px; text-align: center;">Status</th>
                    <th style="width: 190px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($discounts as $d)
                <tr class="discount-row" data-search-target="{{ strtolower($d->name . ' ' . $d->code . ' ' . $d->applies_to_category . ' ' . $d->applicable_grade_level) }}">
                    <td>
                        <strong style="color: #07095a; font-size: 0.92rem; display: block; font-weight: 800; line-height: 1.3;">{{ $d->name }}</strong>
                        @if($d->description)
                            <div style="font-size: 0.76rem; color: #64748b; margin-top: 3px; line-height: 1.35; max-width: 440px;">{{ $d->description }}</div>
                        @endif
                        @if($d->schoolYear)
                            <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 2px;">{{ $d->schoolYear->name }}</div>
                        @endif
                    </td>
                    <td>
                        @if($d->code)
                            <span class="code-pill">{{ $d->code }}</span>
                        @else
                            <span style="color: #94a3b8; font-size: 0.8rem;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($d->isPercentage())
                            <span class="value-chip-pct">
                                <i data-lucide="percent" style="width: 11px; height: 11px;"></i>
                                <span>{{ number_format($d->amount, 0) }}% Off</span>
                            </span>
                        @else
                            <span class="value-chip-fixed">
                                <span>₱{{ number_format($d->amount, 2) }} Off</span>
                            </span>
                        @endif
                    </td>
                    <td>
                        <div style="display: flex; flex-wrap: wrap; gap: 4px; max-width: 220px;">
                            @foreach($d->categories_list as $cat)
                                <span class="category-chip">{{ $cat === 'all' ? 'All Fees' : ucfirst($cat) }}</span>
                            @endforeach
                        </div>
                        @if($d->applicable_grade_level)
                            <div style="font-size: 0.74rem; color: #1e40af; font-weight: 700; margin-top: 4px; display: inline-flex; align-items: center; gap: 3px;">
                                <i data-lucide="bookmark" style="width: 11px; height: 11px;"></i>
                                <span>{{ $d->applicable_grade_level }}</span>
                            </div>
                        @endif
                    </td>
                    <td style="text-align: center; white-space: nowrap;">
                        @if($d->is_combinable)
                            <span style="display: inline-flex; align-items: center; gap: 4px; color: #166534; font-weight: 800; font-size: 0.76rem; background: #dcfce7; padding: 3px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">
                                <i data-lucide="check" style="width: 12px; height: 12px;"></i> Stackable
                            </span>
                        @else
                            <span style="color: #64748b; font-size: 0.76rem; font-weight: 600;">Exclusive</span>
                        @endif
                    </td>
                    <td style="text-align: center; white-space: nowrap;">
                        @if($d->is_active)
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
                            <a href="{{ route('admin.discounts.edit', $d) }}" class="cca-action-btn edit" title="Edit Policy">
                                <i data-lucide="edit-3"></i>
                                <span>Edit</span>
                            </a>
                            <form action="{{ route('admin.discounts.destroy', $d) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Deactivate or delete discount policy: {{ $d->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cca-action-btn danger" title="Deactivate Policy">
                                    <i data-lucide="power-off"></i>
                                    <span>Deactivate</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <tr id="no-discount-filter-match" style="display: none;">
                    <td colspan="7" style="padding: 40px 20px; text-align: center; color: #64748b;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;">
                            <i data-lucide="search-x" style="width: 28px; height: 28px; color: #94a3b8;"></i>
                            <div style="font-weight: 700; color: #07095a; font-size: 0.95rem;">No Matching Discount Policies</div>
                            <div style="font-size: 0.8rem; color: #64748b;">Try adjusting your search query or filter categories.</div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="padding: 50px 20px; text-align: center; color: #64748b;">
                        <div style="width: 64px; height: 64px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px auto; color: #94a3b8;">
                            <i data-lucide="tag" style="width: 32px; height: 32px;"></i>
                        </div>
                        <h4 style="margin: 0 0 6px 0; color: #07095a; font-weight: 800; font-size: 1.1rem;">No Discount Policies Found</h4>
                        <p style="margin: 0 0 16px 0; font-size: 0.85rem; color: #64748b; max-width: 420px; margin-left: auto; margin-right: auto;">
                            No discount policies match the selected criteria. Click below to create sibling, pastoral, or academic scholarships.
                        </p>
                        <a href="{{ route('admin.discounts.create') }}" class="btn btn-navy" style="font-weight: 700; font-size: 0.85rem; text-decoration: none; padding: 9px 18px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px;">
                            <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i>
                            <span>Create First Discount</span>
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($discounts->hasPages())
        <div style="padding: 16px 20px; border-top: 1.5px solid #f1f5f9; background: #f8fafc;">
            {{ $discounts->links() }}
        </div>
    @endif
</div>

{{-- 6. Recently Applied Student Discounts Section --}}
<div class="discount-table-card">
    <div class="table-header-bar" style="background: #ffffff;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(22, 163, 74, 0.1); color: #166534; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="check-circle" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Recently Applied Student Discounts</h3>
                <p style="margin: 2px 0 0; font-size: 0.78rem; color: #64748b;">Live record of subsidies applied to individual student billing ledgers.</p>
            </div>
        </div>
        <div style="font-size: 0.78rem; color: #64748b; font-weight: 600; white-space: nowrap;">
            Latest {{ $recentStudentDiscounts->count() }} Ledger Grants
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="discount-table">
            <thead>
                <tr>
                    <th style="min-width: 220px;">Student Enrollee</th>
                    <th style="min-width: 200px;">Discount Scheme</th>
                    <th style="width: 130px; text-align: right;">Deduction Amount</th>
                    <th style="width: 160px;">Approved By</th>
                    <th style="width: 115px;">Date Granted</th>
                    <th style="width: 240px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentStudentDiscounts as $sd)
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 34px; height: 34px; border-radius: 50%; background: #07095a; color: #ffde1b; font-weight: 900; font-size: 0.78rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                {{ substr($sd->student?->first_name ?? 'S', 0, 1) }}{{ substr($sd->student?->last_name ?? 'T', 0, 1) }}
                            </div>
                            <div>
                                <a href="{{ route('admin.students.show', $sd->student_id) }}" style="font-weight: 800; color: #07095a; text-decoration: none; font-size: 0.88rem;">
                                    {{ $sd->student?->full_name }}
                                </a>
                                <div style="font-size: 0.74rem; color: #64748b; margin-top: 1px;">
                                    {{ $sd->student?->student_number }} &bull; {{ $sd->student?->grade_level }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong style="color: #07095a; font-size: 0.88rem;">{{ $sd->discount_name }}</strong>
                        @if($sd->remarks)
                            <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">{{ $sd->remarks }}</div>
                        @endif
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: 900; font-size: 0.95rem; color: #166534; white-space: nowrap;">
                        -₱{{ number_format($sd->calculated_amount, 2) }}
                    </td>
                    <td>
                        <span style="display: inline-flex; align-items: center; gap: 5px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 4px 9px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; color: #334155; white-space: nowrap;">
                            <i data-lucide="shield-check" style="width: 13px; height: 13px; color: #07095a;"></i>
                            <span>{{ $sd->approver?->name ?: 'System Administrator' }}</span>
                        </span>
                    </td>
                    <td style="color: #64748b; font-size: 0.8rem; font-weight: 600; white-space: nowrap;">
                        {{ $sd->approved_at ? $sd->approved_at->format('M d, Y') : $sd->created_at->format('M d, Y') }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="cca-action-group">
                            <a href="{{ route('admin.students.accounting-file', $sd->student_id) }}" class="cca-action-btn view" title="View Student Accounting File">
                                <i data-lucide="file-text"></i>
                                <span>Accounting File</span>
                            </a>
                            <form action="{{ route('admin.student-discounts.destroy', $sd) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Revoke this discount from {{ $sd->student?->full_name }}? The student ledger will automatically recalculate.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cca-action-btn danger" title="Revoke Discount">
                                    <i data-lucide="x-circle"></i>
                                    <span>Revoke</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 30px; text-align: center; color: #64748b; font-size: 0.85rem;">
                        No student discounts applied yet for this school term.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function filterDiscountPolicies() {
        const query = document.getElementById('discount-quick-search').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.discount-row');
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

        const counter = document.getElementById('discount-count-display');
        if (counter) counter.textContent = visibleCount;

        const noMatchRow = document.getElementById('no-discount-filter-match');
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
