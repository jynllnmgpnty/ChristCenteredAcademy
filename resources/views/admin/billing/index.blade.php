@extends('layouts.dashboard')

@section('title', 'Billing & Balances - Admin')
@section('page_title', 'Billing & Balances')

@section('content')
<style>
    /* Premium Billing Dashboard Styles */
    .calculator-section {
        background: #ffffff;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-lg);
        padding: var(--space-xl);
        margin-top: var(--space-2xl);
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    
    .calc-title-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 2px solid var(--gold-light);
        padding-bottom: var(--space-md);
        margin-bottom: var(--space-lg);
    }

    .calc-title-bar h3 {
        margin: 0;
        color: var(--navy-dark);
        font-family: 'Montserrat', sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group-calc {
        margin-bottom: var(--space-md);
    }

    .form-group-calc label {
        display: block;
        font-weight: 700;
        font-size: 0.85rem;
        color: var(--navy-dark);
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control-calc {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        font-size: 0.9rem;
        background: var(--off-white);
        transition: border-color 0.2s;
    }

    .form-control-calc:focus {
        border-color: var(--navy-light);
        background: #ffffff;
        outline: none;
    }

    .ledger-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: var(--space-md);
        font-size: 0.9rem;
    }

    .ledger-table th, .ledger-table td {
        padding: 10px 12px;
        text-align: left;
        border-bottom: 1px solid var(--gray-200);
    }

    .ledger-table th {
        background: var(--navy-dark);
        color: #ffffff;
        font-weight: 600;
    }

    .ledger-table tr:hover {
        background: var(--off-white);
    }

    .badge-ledger {
        padding: 4px 8px;
        font-weight: 700;
        font-size: 0.75rem;
        border-radius: 4px;
        text-transform: uppercase;
    }

    .badge-tuition { background: rgba(0, 31, 63, 0.1); color: var(--navy-dark); }
    .badge-osf { background: rgba(212, 175, 55, 0.15); color: #8a6d1c; }
    .badge-activity { background: rgba(40, 167, 69, 0.1); color: #1e7e34; }
    
    .billing-two-col {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 900px) {
        .billing-two-col {
            grid-template-columns: 1fr;
        }
    }
</style>

    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner" style="margin-bottom: 24px;">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Financial Treasury</span>
            </div>
            <h1 class="admin-hero-title">Institutional Billing & Balances</h1>
            <p class="admin-hero-subtitle">
                Monitor uncollected student dues, assess collection velocities, and calculate installment payment plans.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.billing.historical-import') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="upload-cloud" style="color: #ffde1b;"></i> <span>Import Historical</span>
            </a>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="receipt" style="color: #ffde1b;"></i> <span>All Payments</span>
            </a>
            <a href="{{ route('admin.fees.index') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus-circle"></i> <span>Manage Fees</span>
            </a>
        </div>
    </div>

    {{-- Top Financial Stats Row --}}
    <div class="admin-stat-grid" style="margin-bottom: 24px;">
        <div class="card" style="padding: 22px; border-left: 4px solid #64748b;">
            <div style="color: #64748b; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Total Assessed Fees</div>
            <div style="font-size: 1.8rem; font-weight: 850; color: #07095a; line-height: 1.1;">₱{{ number_format($totalAssessed, 2) }}</div>
            <small style="color: #94a3b8; font-size: 0.78rem; margin-top: 6px; display: block;">Total institutional billing</small>
        </div>
        
        <div class="card" style="padding: 22px; border-left: 4px solid #059669;">
            <div style="color: #059669; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Total Collected</div>
            <div style="font-size: 1.8rem; font-weight: 850; color: #059669; line-height: 1.1;">₱{{ number_format($totalCollected, 2) }}</div>
            <small style="color: #94a3b8; font-size: 0.78rem; margin-top: 6px; display: block;">Settled & confirmed revenue</small>
        </div>
        
        <div class="card" style="padding: 22px; border-left: 4px solid #cf0707;">
            <div style="color: #cf0707; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Outstanding Balance</div>
            <div style="font-size: 1.8rem; font-weight: 850; color: #cf0707; line-height: 1.1;">₱{{ number_format($outstandingBalance, 2) }}</div>
            <small style="color: #94a3b8; font-size: 0.78rem; margin-top: 6px; display: block;">Requires parent billing reminder</small>
        </div>
        
        <div class="card" style="padding: 22px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; border: none; box-shadow: 0 4px 18px rgba(7, 9, 90, 0.2);">
            <div style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Collection Velocity</div>
            <div style="font-size: 1.8rem; font-weight: 850; color: #ffffff; line-height: 1.1;">{{ $collectionRate }}%</div>
            <div style="height: 6px; background: rgba(255,255,255,0.2); border-radius: 999px; margin-top: 10px; overflow: hidden;">
                <div style="height: 100%; width: {{ $collectionRate }}%; background: #ffde1b; border-radius: 999px;"></div>
            </div>
        </div>
    </div>

<div class="billing-two-col">
    
    {{-- Accounts with Balances --}}
    <div class="card" style="padding: 24px;">
        <div style="padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="alert-circle" style="width: 18px; height: 18px; color: #cf0707;"></i> Top Outstanding Balances
            </h4>
        </div>
        <div class="desktop-table-view">
            <div class="dashboard-table-wrap">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr>
                            <th style="padding: 12px 14px;">Student</th>
                            <th style="padding: 12px 14px;">ID Number</th>
                            <th style="padding: 12px 14px; text-align: right;">Est. Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studentsWithBalances as $student)
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                            <td style="padding: 12px 14px; font-weight: 800; color: #07095a;">
                                <a href="{{ route('admin.students.show', $student->id) }}" style="color: inherit; text-decoration: none;">
                                    {{ $student->last_name }}, {{ $student->first_name }}
                                </a>
                            </td>
                            <td style="padding: 12px 14px; font-size: 0.82rem; color: #64748b; font-family: monospace;">{{ $student->student_number }}</td>
                            <td style="padding: 12px 14px; text-align: right; font-weight: 850; color: #cf0707; font-size: 0.95rem;">
                                ₱{{ number_format($student->balance, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" style="padding: 32px; text-align: center; color: #94a3b8;">No outstanding balances found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Cards View (< 768px) --}}
        <div class="mobile-cards-view">
            @forelse($studentsWithBalances as $student)
                <div class="portal-card-record">
                    <div class="portal-card-record-header">
                        <div style="min-width: 0;">
                            <a href="{{ route('admin.students.show', $student->id) }}" class="portal-card-record-title" style="text-decoration: none;">
                                {{ $student->last_name }}, {{ $student->first_name }}
                            </a>
                            <div class="portal-card-record-sub" style="font-family: monospace;">
                                {{ $student->student_number }}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: #94a3b8;">Est. Balance</div>
                            <div style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 900; color: #cf0707;">
                                ₱{{ number_format($student->balance, 2) }}
                            </div>
                        </div>
                    </div>
                    <div class="portal-card-record-actions">
                        <a href="{{ route('admin.students.show', $student->id) }}#Billing" class="btn btn-outline btn-sm" style="flex: 1; min-height: 38px;">
                            <i data-lucide="receipt" style="width: 14px; height: 14px;"></i> View Account
                        </a>
                        <a href="{{ route('admin.students.accounting-file', $student->id) }}" class="btn btn-gold btn-sm" style="flex: 1; min-height: 38px; font-weight: 700; color: #07095a;" title="View & Print Official Pupil's Accounting File">
                            <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> Accounting File
                        </a>
                        <a href="{{ route('admin.payments.create', ['student_id' => $student->id]) }}" class="btn btn-navy btn-sm" style="flex: 1; min-height: 38px; font-weight: 700;">
                            <i data-lucide="plus-circle" style="width: 14px; height: 14px;"></i> Record Payment
                        </a>
                    </div>
                </div>
            @empty
                <div style="padding: 24px; text-align: center; color: #94a3b8; font-size: 0.88rem;">No outstanding balances found.</div>
            @endforelse
        </div>
    </div>

    {{-- Recent Payments --}}
    <div class="card" style="padding: 0;">
        <div style="padding: var(--space-md) var(--space-lg); border-bottom: 1px solid var(--gray-200);">
            <h4 style="margin: 0; font-family: 'Montserrat', sans-serif; color: var(--navy-dark);">Recent Payments</h4>
        </div>
        <div style="padding: var(--space-sm) 0;">
            @forelse($recentPayments as $payment)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px var(--space-lg); border-bottom: 1px solid var(--gray-50);">
                <div>
                    <div style="font-weight: 600; color: var(--navy-dark); font-size: 0.85rem;">{{ $payment->student->full_name ?? 'Unknown Student' }}</div>
                    <div style="font-size: 0.75rem; color: var(--gray-500); display: flex; align-items: center; gap: 4px;">
                        <i data-lucide="clock" style="width:12px;height:12px;"></i> {{ $payment->payment_date->format('M d, Y') }}
                        &nbsp;·&nbsp;
                        <span style="text-transform: uppercase;">{{ str_replace('_', ' ', $payment->payment_method) }}</span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-weight: 700; color: var(--success); font-size: 0.9rem;">+₱{{ number_format($payment->amount, 2) }}</div>
                </div>
            </div>
            @empty
            <div style="text-align: center; padding: var(--space-lg) 0; color: var(--gray-400); font-size: 0.85rem;">No recent payments.</div>
            @endforelse
        </div>
        <div style="padding: var(--space-sm) var(--space-lg); border-top: 1px solid var(--gray-200); text-align: center;">
            <a href="{{ route('admin.payments.index') }}" style="font-size: 0.8rem; color: var(--navy-light); font-weight: 600; text-decoration: none;">View Payment Ledger →</a>
        </div>
    </div>
</div>

{{-- Premium Billing Calculator --}}
<div class="calculator-section">
    <div class="calc-title-bar">
        <i data-lucide="calculator" style="width: 24px; height: 24px; color: var(--gold-primary);"></i>
        <h3>Interactive Installment Tranches &amp; Ledger Simulator</h3>
    </div>
    <p style="color: var(--gray-500); font-size: 0.85rem; margin-bottom: var(--space-lg);">
        Simulate custom student installment ledger schedules instantly. Baseline costs match CCALCI official guidelines.
    </p>

    <div class="grid-responsive-2" style="align-items: start;">
        
        {{-- Controls Column --}}
        <div>
            <div class="form-group-calc">
                <label>Target Grade Level</label>
                <select id="calc_level" class="form-control-calc">
                    <option value="Kindergarten">Kindergarten (Tuition: 15k, OSF: 11k)</option>
                    <option value="Grades 1-3">Grades 1-3 (Tuition: 17k, OSF: 11.9k)</option>
                    <option value="Grades 4-6">Grades 4-6 (Tuition: 19k, OSF: 11.9k)</option>
                </select>
            </div>

            <div class="form-group-calc">
                <label>Early Bird Discount</label>
                <select id="calc_early_bird" class="form-control-calc">
                    <option value="0">None (After May 29)</option>
                    <option value="750">Paid on/before May 29 (₱750 Off)</option>
                    <option value="1000">Paid on/before April 30 (₱1,000 Off)</option>
                </select>
            </div>

            <div class="form-group-calc">
                <label>Sibling Discount Tier</label>
                <select id="calc_sibling" class="form-control-calc">
                    <option value="1.00">Child 1 (0% Tuition Discount)</option>
                    <option value="0.80">Child 2 (20% Tuition Discount)</option>
                    <option value="0.75">Child 3+ (25% Tuition Discount)</option>
                </select>
            </div>

            <div class="form-group-calc">
                <label>Activity Fees (Optional)</label>
                <input type="number" id="calc_activity" value="0" class="form-control-calc">
            </div>

            <div style="margin-top: var(--space-md); border-top: 1px solid var(--gray-200); padding-top: var(--space-md);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.85rem;">
                    <span>Base Tuition:</span>
                    <strong id="summary_base_tuition">₱0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.85rem; color: var(--success);">
                    <span>Discount Savings:</span>
                    <strong id="summary_savings">₱0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.85rem;">
                    <span>Net Tuition:</span>
                    <strong id="summary_net_tuition">₱0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.85rem;">
                    <span>OSF Fees:</span>
                    <strong id="summary_osf">₱0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: var(--space-md); border-bottom: 2px solid var(--gray-200); padding-bottom: 6px; font-size: 1rem; font-weight: 700; color: var(--navy-dark);">
                    <span>Grand Total:</span>
                    <strong id="summary_grand_total">₱0.00</strong>
                </div>
            </div>
        </div>

        {{-- Live Installments Schedule Tranches Output Column --}}
        <div>
            <h4 style="margin: 0 0 10px 0; color: var(--navy-dark); font-size: 0.95rem; text-transform: uppercase;">Generated Installment Ledger Schedule</h4>
            <div style="max-height: 400px; overflow-y: auto; border: 1px solid var(--gray-200); border-radius: var(--radius-sm);">
                <table class="ledger-table" style="margin-top:0;">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Target Due</th>
                            <th style="text-align:right;">Amount Due</th>
                        </tr>
                    </thead>
                    <tbody id="ledger_tbody">
                        {{-- Filled dynamically via javascript --}}
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const levelSelect = document.getElementById('calc_level');
    const earlyBirdSelect = document.getElementById('calc_early_bird');
    const siblingSelect = document.getElementById('calc_sibling');
    const activityInput = document.getElementById('calc_activity');

    // UI elements
    const summaryBaseTuition = document.getElementById('summary_base_tuition');
    const summarySavings = document.getElementById('summary_savings');
    const summaryNetTuition = document.getElementById('summary_net_tuition');
    const summaryOsf = document.getElementById('summary_osf');
    const summaryGrandTotal = document.getElementById('summary_grand_total');
    const ledgerTbody = document.getElementById('ledger_tbody');

    function formatPHP(amount) {
        return '₱' + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalculate() {
        const level = levelSelect.value;
        const earlyBird = parseFloat(earlyBirdSelect.value);
        const siblingMultiplier = parseFloat(siblingSelect.value);
        const activityTotal = parseFloat(activityInput.value) || 0.00;

        // Base cost mapping
        let baseTuition = 19000.00;
        let osfTotal = 11900.00;

        if (level === 'Kindergarten') {
            baseTuition = 15000.00;
            osfTotal = 11000.00;
        } else if (level === 'Grades 1-3') {
            baseTuition = 17000.00;
            osfTotal = 11900.00;
        }

        // Apply Sibling discount to tuition
        const discountedTuition = baseTuition * siblingMultiplier;
        // Apply Early Bird to tuition
        const netTuition = Math.max(0, discountedTuition - earlyBird);
        const savings = (baseTuition - discountedTuition) + earlyBird;
        
        const grandTotal = netTuition + osfTotal + activityTotal;

        // Update Summary Card
        summaryBaseTuition.textContent = formatPHP(baseTuition);
        summarySavings.textContent = formatPHP(savings);
        summaryNetTuition.textContent = formatPHP(netTuition);
        summaryOsf.textContent = formatPHP(osfTotal);
        summaryGrandTotal.textContent = formatPHP(grandTotal);

        // Generate Installment Tranches list
        let rows = '';

        // 1. Tuition divided into 10 monthly payments (June 2026 to March 2027)
        const tuitionMonthly = Math.round((netTuition / 10) * 100) / 100;
        const months = [
            'June 15, 2026', 'July 15, 2026', 'August 15, 2026', 'September 15, 2026', 'October 15, 2026',
            'November 15, 2026', 'December 15, 2026', 'January 15, 2027', 'February 15, 2027', 'March 15, 2027'
        ];
        
        let tuitionSum = 0;
        months.forEach((m, idx) => {
            let amt = tuitionMonthly;
            if (idx === 9) {
                amt = Math.round((netTuition - tuitionSum) * 100) / 100;
            }
            tuitionSum += amt;
            rows += `
                <tr>
                    <td><span class="badge-ledger badge-tuition">Tuition</span></td>
                    <td>Tuition Fee — Installment #${idx + 1}</td>
                    <td>${m}</td>
                    <td style="text-align:right; font-weight:700;">${formatPHP(amt)}</td>
                </tr>
            `;
        });

        // 2. OSF exact breakdown based on level
        let osfTranches = [];
        if (level === 'Kindergarten') {
            osfTranches = [
                { desc: 'Other School Fees — Upon Enrollment', amt: 4500.00, due: 'Upon Enrollment' },
                { desc: 'Other School Fees — Tuesday, June 30, 2026', amt: 2200.00, due: 'June 30, 2026' },
                { desc: 'Other School Fees — Friday, July 31, 2026', amt: 2200.00, due: 'July 31, 2026' },
                { desc: 'Other School Fees — Monday, August 31, 2026', amt: 2100.00, due: 'August 31, 2026' }
            ];
        } else {
            osfTranches = [
                { desc: 'Other School Fees — Upon Enrollment', amt: 5000.00, due: 'Upon Enrollment' },
                { desc: 'Other School Fees — Tuesday, June 30, 2026', amt: 2300.00, due: 'June 30, 2026' },
                { desc: 'Other School Fees — Friday, July 31, 2026', amt: 2300.00, due: 'July 31, 2026' },
                { desc: 'Other School Fees — Monday, August 31, 2026', amt: 2300.00, due: 'August 31, 2026' }
            ];
        }

        // Adjust or scale OSF tranches if custom OSF is entered in input
        const expectedOsfTotal = (level === 'Kindergarten') ? 11000.00 : 11900.00;
        const scale = (osfTotal > 0 && Math.abs(osfTotal - expectedOsfTotal) > 0.01) ? (osfTotal / expectedOsfTotal) : 1.0;

        let osfSum = 0;
        osfTranches.forEach((tranche, idx) => {
            let amt = (idx === 3) ? (osfTotal - osfSum) : Math.round((tranche.amt * scale) * 100) / 100;
            osfSum += amt;

            rows += `
                <tr>
                    <td><span class="badge-ledger badge-osf">OSF</span></td>
                    <td>${tranche.desc}</td>
                    <td>${tranche.due}</td>
                    <td style="text-align:right; font-weight:700;">${formatPHP(amt)}</td>
                </tr>
            `;
        });

        // 3. Activity fee divided into 4 quarterly payments (June, August, October, December)
        if (activityTotal > 0) {
            const actQuarterly = Math.round((activityTotal / 4) * 100) / 100;
            const actMonths = ['June 15, 2026', 'August 15, 2026', 'October 15, 2026', 'December 15, 2026'];
            let actSum = 0;
            actMonths.forEach((m, idx) => {
                let amt = actQuarterly;
                if (idx === 3) {
                    amt = Math.round((activityTotal - actSum) * 100) / 100;
                }
                actSum += amt;
                rows += `
                    <tr>
                        <td><span class="badge-ledger badge-activity">Activity</span></td>
                        <td>Co-curricular Activity Fee — Q${idx + 1}</td>
                        <td>${m}</td>
                        <td style="text-align:right; font-weight:700;">${formatPHP(amt)}</td>
                    </tr>
                `;
            });
        }

        ledgerTbody.innerHTML = rows;
    }

    // Attach listeners
    levelSelect.addEventListener('change', recalculate);
    earlyBirdSelect.addEventListener('change', recalculate);
    siblingSelect.addEventListener('change', recalculate);
    activityInput.addEventListener('input', recalculate);

    recalculate(); // Init on page load
});
</script>
@endsection
