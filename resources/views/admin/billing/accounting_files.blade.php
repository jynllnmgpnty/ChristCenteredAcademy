@extends('layouts.dashboard')

@section('title', "Pupil Accounting Files - Financial Management")
@section('page_title', "Pupil Accounting Files")

@section('content')
<div style="display: flex; flex-direction: column; gap: 22px;">
    {{-- 1. Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 720px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Financial Management • Official Print Ledger</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.35rem, 2.4vw, 1.85rem); font-weight: 900; margin: 0 0 8px 0;">
                Pupil's Accounting Files
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.9rem; margin: 0; line-height: 1.5;">
                Search any enrolled pupil across academic years to inspect derived ledger balances and print official CCA Accounting File forms.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.billing.index', ['school_year_id' => $schoolYearId]) }}" class="btn btn-hero-glass">
                <i data-lucide="calculator"></i> <span>Billing Overview</span>
            </a>
            <a href="{{ route('admin.payments.create') }}" class="btn btn-hero-gold">
                <i data-lucide="plus-circle"></i> <span>Encode Payment</span>
            </a>
        </div>
    </div>

    {{-- 2. Search & Filter Strip --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 18px 20px; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);">
        <form method="GET" action="{{ route('admin.billing.accounting-files') }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; align-items: end;">
            <div>
                <label style="display: block; font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Search Pupil</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, Student No., or LRN..." style="width: 100%; padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; color: #07095a; font-weight: 600; box-sizing: border-box;">
            </div>

            <div>
                <label style="display: block; font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Academic Year</label>
                <select name="school_year_id" style="width: 100%; padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; color: #07095a; font-weight: 700; background: #fff;">
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ (int)$schoolYearId === (int)$sy->id ? 'selected' : '' }}>
                            {{ $sy->name }} {{ $sy->is_current ? '(Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Grade Level</label>
                <select name="grade_level" style="width: 100%; padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; color: #07095a; font-weight: 700; background: #fff;">
                    <option value="">All Grade Levels</option>
                    @foreach($gradeLevels as $gl)
                        <option value="{{ $gl }}" {{ request('grade_level') === $gl ? 'selected' : '' }}>{{ $gl }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy" style="flex: 1; padding: 10px 16px; border-radius: 10px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                    <i data-lucide="search" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'grade_level']))
                    <a href="{{ route('admin.billing.accounting-files', ['school_year_id' => $schoolYearId]) }}" style="padding: 10px 14px; border-radius: 10px; background: #f1f5f9; color: #475569; font-weight: 700; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center;">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 3. Pupil Accounting Directory Table --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 18px rgba(7, 9, 90, 0.03); overflow: hidden;">
        @if($students->count() > 0)
            <div class="desktop-table-view" style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.86rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; text-align: left;">
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Student No.</th>
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Pupil Name</th>
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Grade Level</th>
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; text-align: right;">Net Assessed</th>
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; text-align: right;">Remaining Balance</th>
                            <th style="padding: 13px 18px; color: #475569; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $stu)
                            @php
                                $enr = $stu->enrollments->first();
                                $effGrade = $enr?->grade_level ?: $stu->grade_level;
                                $fees = $stu->studentFees;
                                $gross = (float) $fees->sum('total_amount');
                                $disc = (float) $fees->sum('discount_amount');
                                $adj = (float) $fees->sum('adjustment_amount');
                                $netAssessed = max(0, round($gross - $disc + $adj, 2));
                                $remBal = (float) $fees->sum('balance');
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 13px 18px; font-family: monospace; font-weight: 800; color: #07095a;">
                                    {{ $stu->student_number }}
                                </td>
                                <td style="padding: 13px 18px;">
                                    <div style="font-weight: 800; color: #07095a;">{{ $stu->last_name }}, {{ $stu->first_name }} {{ $stu->middle_name ? strtoupper(substr($stu->middle_name, 0, 1)) . '.' : '' }}</div>
                                    <div style="font-size: 0.74rem; color: #64748b;">LRN: {{ $stu->lrn ?? '—' }}</div>
                                </td>
                                <td style="padding: 13px 18px; font-weight: 700; color: #334155;">
                                    {{ $effGrade }}
                                </td>
                                <td style="padding: 13px 18px; text-align: right; font-weight: 700; color: #334155;">
                                    @if($fees->isEmpty())
                                        <span style="color: #94a3b8;">Not Assessed</span>
                                    @else
                                        ₱{{ number_format($netAssessed, 2) }}
                                    @endif
                                </td>
                                <td style="padding: 13px 18px; text-align: right;">
                                    @if($fees->isEmpty())
                                        <span style="background: #f1f5f9; color: #64748b; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">No Fees</span>
                                    @elseif($remBal <= 0)
                                        <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">Fully Paid</span>
                                    @else
                                        <span style="color: #cf0707; font-weight: 900;">₱{{ number_format($remBal, 2) }}</span>
                                    @endif
                                </td>
                                <td style="padding: 13px 18px; text-align: right;">
                                    <div style="display: inline-flex; gap: 6px; align-items: center;">
                                        <a href="{{ route('admin.students.accounting-file', ['student' => $stu, 'school_year_id' => $schoolYearId]) }}" style="display: inline-flex; align-items: center; gap: 5px; background: #eef2ff; color: #07095a; border: 1px solid #c7d2fe; padding: 6px 11px; border-radius: 8px; font-size: 0.76rem; font-weight: 800; text-decoration: none;">
                                            <i data-lucide="eye" style="width: 13px; height: 13px;"></i> View
                                        </a>
                                        <a href="{{ route('admin.students.accounting-file', ['student' => $stu, 'school_year_id' => $schoolYearId, 'print' => 1]) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 5px; background: #07095a; color: #ffde1b; border: 1px solid #07095a; padding: 6px 12px; border-radius: 8px; font-size: 0.76rem; font-weight: 800; text-decoration: none;">
                                            <i data-lucide="printer" style="width: 13px; height: 13px;"></i> Print
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view" style="padding: 14px; display: none;">
                @foreach($students as $stu)
                    @php
                        $enr = $stu->enrollments->first();
                        $effGrade = $enr?->grade_level ?: $stu->grade_level;
                        $remBal = (float) $stu->studentFees->sum('balance');
                    @endphp
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                            <div>
                                <div style="font-weight: 800; color: #07095a;">{{ $stu->last_name }}, {{ $stu->first_name }}</div>
                                <div style="font-size: 0.75rem; color: #64748b;">{{ $stu->student_number }} • {{ $effGrade }}</div>
                            </div>
                            <span style="font-weight: 900; color: {{ $remBal <= 0 ? '#047857' : '#cf0707' }}; font-size: 0.84rem;">
                                {{ $stu->studentFees->isEmpty() ? 'No Fees' : ($remBal <= 0 ? 'Fully Paid' : '₱' . number_format($remBal, 2)) }}
                            </span>
                        </div>
                        <div style="display: flex; gap: 8px; margin-top: 10px;">
                            <a href="{{ route('admin.students.accounting-file', ['student' => $stu, 'school_year_id' => $schoolYearId]) }}" style="flex: 1; text-align: center; background: #eef2ff; color: #07095a; padding: 7px 10px; border-radius: 8px; font-size: 0.78rem; font-weight: 800; text-decoration: none;">View Ledger</a>
                            <a href="{{ route('admin.students.accounting-file', ['student' => $stu, 'school_year_id' => $schoolYearId, 'print' => 1]) }}" target="_blank" style="flex: 1; text-align: center; background: #07095a; color: #ffde1b; padding: 7px 10px; border-radius: 8px; font-size: 0.78rem; font-weight: 800; text-decoration: none;">Print Official</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="padding: 14px 18px; border-top: 1px solid #f1f5f9;">
                {{ $students->links() }}
            </div>
        @else
            <div style="padding: 48px 20px; text-align: center; color: #64748b;">
                <i data-lucide="users-round" style="width: 38px; height: 38px; color: #cbd5e1; margin-bottom: 8px;"></i>
                <div style="font-weight: 700; color: #334155;">No pupils matched your filter criteria.</div>
            </div>
        @endif
    </div>
</div>
@endsection

