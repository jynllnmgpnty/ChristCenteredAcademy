<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Facility Expansion Proposal - Christ Centered Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            color: #0f172a;
            background: #ffffff;
            margin: 0;
            padding: 40px;
            font-size: 13px;
            line-height: 1.6;
        }

        .proposal-container {
            max-width: 850px;
            margin: 0 auto;
        }

        .letterhead {
            text-align: center;
            border-bottom: 3px double #07095a;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .school-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            font-weight: 900;
            color: #07095a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .school-subtitle {
            font-size: 0.85rem;
            color: #b45309;
            font-weight: 700;
            margin: 4px 0;
        }

        .school-meta {
            font-size: 0.8rem;
            color: #64748b;
        }

        .proposal-title-box {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-left: 6px solid #07095a;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 25px;
        }

        .proposal-title-box h2 {
            margin: 0 0 6px 0;
            font-family: 'Outfit', sans-serif;
            color: #07095a;
            font-size: 1.3rem;
            font-weight: 800;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 10px;
            font-size: 0.82rem;
        }

        h3.section-header {
            font-family: 'Outfit', sans-serif;
            font-size: 1.05rem;
            font-weight: 800;
            color: #07095a;
            border-bottom: 1.5px solid #07095a;
            padding-bottom: 6px;
            margin: 28px 0 12px 0;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }

        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
        }

        th {
            background: #f1f5f9;
            color: #07095a;
            font-weight: 700;
            text-align: left;
        }

        .text-center { text-align: center; }
        .text-right  { text-align: right; }

        .capex-table th { background: #e0e7ff; }

        .action-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 12px;
            background: #fafafa;
        }

        .action-title {
            font-weight: 800;
            color: #07095a;
            margin-bottom: 4px;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #cbd5e1;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 45px;
            padding-top: 6px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="proposal-container">
        <div class="no-print" style="margin-bottom: 20px; text-align: right;">
            <button onclick="window.print()" style="background: #07095a; color: #ffde1b; font-weight: 800; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer;">
                Print / Save as PDF
            </button>
        </div>

        {{-- Letterhead --}}
        <div class="letterhead">
            <h1 class="school-title">{{ $cms['general.school_name'] ?? config('school.school_name', 'Christ Centered Academy of Lipa City Inc.') }}</h1>
            <div class="school-subtitle">"{{ $cms['general.tagline'] ?? config('school.motto', 'We do what we love, we love what we do') }}" &bull; School ID: {{ config('school.school_id', '427030') }}</div>
            <div class="school-meta">{{ $cms['general.address'] ?? config('school.address', 'Purok 1, Inosluban, Lipa City, Batangas') }} &bull; Tel: {{ $cms['general.phone'] ?? (config('school.contact_numbers')[0] ?? '(043) 404-9927') }} &bull; {{ $cms['general.email'] ?? 'ccalipainc@gmail.com' }}</div>
        </div>

        {{-- Proposal Meta Box --}}
        <div class="proposal-title-box">
            <h2>FACILITIES & CLASSROOM EXPANSION PROPOSAL</h2>
            <div style="font-size: 0.85rem; color: #475569;">
                Prepared for the Board of Trustees, Executive Directress & Academic Administration
            </div>
            <div class="meta-grid">
                <div><strong>Date Generated:</strong> {{ date('F d, Y') }}</div>
                <div><strong>Simulation Horizon:</strong> 3 School Years ({{ $analytics['predictive']['school_years']['year_1'] }} – {{ $analytics['predictive']['school_years']['year_3'] }})</div>
                <div><strong>Enrollment Growth Assumption:</strong> {{ $analytics['predictive']['simulated_growth_rate'] > 0 ? '+' : '' }}{{ $analytics['predictive']['simulated_growth_rate'] }}% annually</div>
                <div><strong>Classroom Standard Cap:</strong> {{ $capacity }} Pupils / Room (Kinder: 25)</div>
                <div><strong>DepEd Standard:</strong> Order No. 47 (Kinder: 25 max, Elem: 30)</div>
                <div><strong>Baseline Source:</strong> {{ $analytics['descriptive']['baseline_source'] ?? 'Active Census' }} ({{ $analytics['predictive']['school_years']['current'] }})</div>
            </div>
        </div>

        {{-- Section 1: Executive Summary --}}
        <h3 class="section-header">1. Executive Summary</h3>
        <p>
            This proposal provides a data-driven capital expenditure and classroom readiness forecast based on demographic cohort progression (feeder advancement from Kindergarten through Grade 6), active enrollment census records, and parent sentiment indicators. Under the evaluated scenario of <strong>{{ $analytics['predictive']['simulated_growth_rate'] > 0 ? '+' : '' }}{{ $analytics['predictive']['simulated_growth_rate'] }}% annual growth</strong> with standard DepEd section caps (<strong>25 pupils for Kindergarten, {{ $capacity }} for Grades 1–6</strong>), the academy projects a peak requirement of <strong>{{ $analytics['prescriptive']['financial_capex']['total_rooms_needed'] }} additional classroom(s)</strong> and <strong>{{ $analytics['prescriptive']['financial_capex']['teachers_to_hire'] }} licensed educator(s) (LPT)</strong> spanning <strong>{{ $analytics['predictive']['school_years']['year_1'] }} through {{ $analytics['predictive']['school_years']['year_3'] }}</strong>.
        </p>

        {{-- Section 2: Current Inventory Baseline (Descriptive) --}}
        <h3 class="section-header">2. Current Physical Facilities & Enrollment Baseline</h3>
        <table>
            <thead>
                <tr>
                    <th>Grade Level</th>
                    <th class="text-center">Active Classrooms</th>
                    <th class="text-center">Capacity Ceiling</th>
                    <th class="text-center">Current Enrolled</th>
                    <th class="text-center">Utilization</th>
                    <th class="text-right">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analytics['descriptive']['grade_breakdown'] as $grade => $g)
                <tr>
                    <td><strong>{{ $grade }}</strong></td>
                    <td class="text-center">{{ $g['active_rooms'] }}</td>
                    <td class="text-center">{{ $g['seating_capacity'] }} seats</td>
                    <td class="text-center"><strong>{{ $g['current_enrolled'] }}</strong></td>
                    <td class="text-center">{{ $g['utilization_pct'] }}%</td>
                    <td class="text-right"><strong>{{ $g['status_badge'] }}</strong></td>
                </tr>
                @endforeach
                <tr style="background: #f8fafc; font-weight: 800;">
                    <td>TOTAL CAMPUS</td>
                    <td class="text-center">{{ $analytics['descriptive']['total_physical_rooms'] }} Rooms</td>
                    <td class="text-center">{{ $analytics['descriptive']['total_seating_capacity'] }} Seats</td>
                    <td class="text-center">{{ $analytics['descriptive']['total_active_students'] }} Pupils</td>
                    <td class="text-center">{{ $analytics['descriptive']['overall_utilization'] }}%</td>
                    <td class="text-right">{{ $analytics['descriptive']['overall_utilization'] >= 90 ? 'High' : 'Healthy' }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Section 3: Predictive 3-Year Enrollment Forecast (Rubix ML) --}}
        <h3 class="section-header">3. 3-Year Predictive Enrollment Forecast (Rubix ML)</h3>
        <table>
            <thead>
                <tr>
                    <th>Grade Level</th>
                    <th class="text-center">{{ $analytics['predictive']['school_years']['previous'] ?? 'Past S.Y.' }}<br><small style="color: #64748b; font-weight: normal;">Past Actual</small></th>
                    <th class="text-center">{{ $analytics['predictive']['school_years']['current'] }}<br><small style="color: #64748b; font-weight: normal;">Current</small></th>
                    <th class="text-center">{{ $analytics['predictive']['school_years']['year_1'] }}<br><small style="color: #2563eb; font-weight: normal;">Year 1 Proj</small></th>
                    <th class="text-center">{{ $analytics['predictive']['school_years']['year_2'] }}<br><small style="color: #d97706; font-weight: normal;">Year 2 Proj</small></th>
                    <th class="text-center">{{ $analytics['predictive']['school_years']['year_3'] }}<br><small style="color: #7c3aed; font-weight: normal;">Year 3 Proj</small></th>
                    <th class="text-center">Year 3 Rooms Needed</th>
                    <th class="text-right">Projected Deficit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analytics['predictive']['grade_analytics'] as $grade => $p)
                <tr>
                    <td><strong>{{ $grade }}</strong></td>
                    <td class="text-center" style="color: #64748b;">{{ $p['previous_enrolled'] ?? '—' }}</td>
                    <td class="text-center"><strong>{{ $p['current_enrolled'] }}</strong></td>
                    <td class="text-center">{{ $p['projections']['year_1'] }}</td>
                    <td class="text-center">{{ $p['projections']['year_2'] }}</td>
                    <td class="text-center"><strong>{{ $p['projections']['year_3'] }}</strong></td>
                    <td class="text-center">{{ $p['rooms_needed_y3'] }}</td>
                    <td class="text-right">
                        @if($p['room_deficit_y3'] > 0)
                        <strong style="color: #cf0707;">-{{ $p['room_deficit_y3'] }} Room(s)</strong>
                        @else
                        <span style="color: #059669;">Adequate</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Section 4: Prescriptive CapEx Budget Breakdown --}}
        <h3 class="section-header">4. Capital Expenditure & Financial Requisite</h3>
        <table class="capex-table">
            <thead>
                <tr>
                    <th>Expansion Expenditure Item</th>
                    <th class="text-center">Quantity</th>
                    <th class="text-right">Unit Benchmark</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Standard DepEd Classroom Construction / Renovation (7m × 9m)</td>
                    <td class="text-center">{{ $analytics['prescriptive']['financial_capex']['total_rooms_needed'] }} Room(s)</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['unit_costs']['construction'] ?? 450000, 2) }}</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['construction_subtotal'], 2) }}</td>
                </tr>
                <tr>
                    <td>Classroom Furnishings & Equipment (30 Armchairs, Teacher Table, Whiteboard, Lighting/Fans)</td>
                    <td class="text-center">{{ $analytics['prescriptive']['financial_capex']['total_rooms_needed'] }} Set(s)</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['unit_costs']['furnishing'] ?? 45000, 2) }}</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['furnishing_subtotal'], 2) }}</td>
                </tr>
                <tr>
                    <td>Faculty Staffing Requisite (PRC Licensed Professional Teacher - LPT Adviser)</td>
                    <td class="text-center">{{ $analytics['prescriptive']['financial_capex']['teachers_to_hire'] }} Teacher(s)</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['unit_costs']['teacher_opex'] ?? 364000, 2) }} / yr</td>
                    <td class="text-right">₱{{ number_format($analytics['prescriptive']['financial_capex']['teacher_annual_opex'], 2) }}</td>
                </tr>
                <tr style="background: #f8fafc; font-weight: 800; font-size: 0.95rem;">
                    <td colspan="3">ESTIMATED CAPITAL INVESTMENT REQUIREMENT (CAPEX)</td>
                    <td class="text-right" style="color: #07095a;">
                        ₱{{ number_format($analytics['prescriptive']['financial_capex']['grand_total_capex'], 2) }}
                    </td>
                </tr>
                <tr style="background: #eef2ff; font-weight: 900; font-size: 0.95rem; border-top: 2px solid #07095a;">
                    <td colspan="3">TOTAL 3-YEAR STRATEGIC BUDGET (CAPEX + 3-YEAR STAFFING OPEX)</td>
                    <td class="text-right" style="color: #07095a;">
                        ₱{{ number_format($analytics['prescriptive']['financial_capex']['total_three_year_budget'], 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        {{-- Section 5: Prescriptive Strategic Action Plan --}}
        <h3 class="section-header">5. Prescriptive Strategic Recommendations</h3>
        
        @if(count($analytics['prescriptive']['high_surge']) > 0)
        <h4 style="margin: 12px 0 6px 0; color: #07095a; font-size: 0.9rem;">A. Capacity Surge & Facility Solutions</h4>
        @foreach($analytics['prescriptive']['high_surge'] as $presc)
        <div class="action-card">
            <div class="action-title">[{{ $presc['priority'] }}] {{ $presc['title'] }}</div>
            <div style="font-size: 0.82rem; color: #475569; margin-bottom: 6px;">{{ $presc['description'] }}</div>
            <ul style="margin: 0; padding-left: 18px; font-size: 0.8rem;">
                @foreach($presc['action_items'] as $act)
                <li>{{ $act }}</li>
                @endforeach
            </ul>
        </div>
        @endforeach
        @endif

        @if(count($analytics['prescriptive']['low_enrollment']) > 0)
        <h4 style="margin: 16px 0 6px 0; color: #b45309; font-size: 0.9rem;">B. Under-Enrollment, Space Repurposing & Parent Sentiment Actions</h4>
        @foreach($analytics['prescriptive']['low_enrollment'] as $presc)
        <div class="action-card">
            <div class="action-title" style="color: #b45309;">[{{ $presc['priority'] }}] {{ $presc['title'] }}</div>
            <div style="font-size: 0.82rem; color: #475569; margin-bottom: 6px;">{{ $presc['description'] }}</div>
            <ul style="margin: 0; padding-left: 18px; font-size: 0.8rem;">
                @foreach($presc['action_items'] as $act)
                <li>{{ $act }}</li>
                @endforeach
            </ul>
        </div>
        @endforeach
        @endif

        {{-- Section 6: Signatures --}}
        <div class="signatures-grid">
            <div>
                <div style="font-size: 0.78rem; color: #64748b;">Prepared by:</div>
                <div class="signature-line">Facilities & Academic Planning</div>
            </div>
            <div>
                <div style="font-size: 0.78rem; color: #64748b;">Reviewed by:</div>
                <div class="signature-line">School Principal / Administrator</div>
            </div>
            <div>
                <div style="font-size: 0.78rem; color: #64748b;">Approved by:</div>
                <div class="signature-line">Board of Trustees / Directress</div>
            </div>
        </div>
    </div>
</body>
</html>
