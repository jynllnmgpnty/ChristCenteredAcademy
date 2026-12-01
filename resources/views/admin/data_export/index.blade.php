@extends('layouts.dashboard')

@section('title', 'Data Export Center - System Oversight')
@section('page_title', 'Institutional Data Export & Archival')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px; max-width: 1200px; margin: 0 auto; width: 100%;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner" style="background: linear-gradient(135deg, #07095a 0%, #0d1b6e 60%, #1e3a8a 100%); border-radius: 16px; padding: 26px 30px; position: relative; overflow: hidden; border: 1px solid rgba(255, 222, 27, 0.2); box-shadow: 0 10px 25px -5px rgba(7, 9, 90, 0.25);">
        <div style="position: relative; z-index: 2; max-width: 820px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="download-cloud" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">System Oversight • Archival & Reports</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.95rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Institutional Data Export Center
            </h1>
            <p style="color: rgba(255, 255, 255, 0.88); font-size: 0.92rem; margin: 0; line-height: 1.55;">
                Export institutional datasets for current or previous school years. Extract student censuses, quarterly grades, tuition collections, faculty timetables, and attendance logs in standardized CSV format.
            </p>
        </div>
    </div>

    {{-- School Year Selector Filter Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 20px 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <label style="font-weight: 800; color: #07095a; font-size: 0.88rem; display: block; margin-bottom: 6px;">
                    Select Academic Year Target:
                </label>
                <form action="{{ route('admin.data-export.index') }}" method="GET" id="sySelectForm" style="margin: 0; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <select name="school_year_id" onchange="document.getElementById('sySelectForm').submit();" style="padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-weight: 800; font-size: 0.95rem; color: #07095a; background: #f8fafc; min-width: 280px;">
                        @foreach($schoolYears as $sy)
                            <option value="{{ $sy->id }}" {{ ($selectedSy && $selectedSy->id === $sy->id) ? 'selected' : '' }}>
                                S.Y. {{ $sy->name }} {{ $sy->is_current ? '★ (Current Active)' : '(Previous Term)' }}
                            </option>
                        @endforeach
                        <option value="all" {{ $selectedSyId === 'all' ? 'selected' : '' }}>
                            📁 All Academic Years (Lifetime Archive)
                        </option>
                    </select>

                    <noscript>
                        <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700;">Filter</button>
                    </noscript>
                </form>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Active Term Scope:</span>
                @if($selectedSy)
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: {{ $selectedSy->is_current ? '#ecfdf5' : '#eff6ff' }}; border: 1px solid {{ $selectedSy->is_current ? '#a7f3d0' : '#bfdbfe' }}; color: {{ $selectedSy->is_current ? '#047857' : '#1d4ed8' }}; padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 800;">
                        <i data-lucide="{{ $selectedSy->is_current ? 'check-circle' : 'history' }}" style="width: 14px; height: 14px;"></i>
                        S.Y. {{ $selectedSy->name }} {{ $selectedSy->is_current ? '(Current Active)' : '(Previous Term)' }}
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #faf5ff; border: 1px solid #e9d5ff; color: #7e22ce; padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 800;">
                        <i data-lucide="archive" style="width: 14px; height: 14px;"></i> All School Years Combined
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Metrics Summary Cards for Selected School Year --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        <div style="background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 18px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.76rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Students / Census</span>
                <i data-lucide="users" style="width: 16px; height: 16px; color: #07095a;"></i>
            </div>
            <div style="font-size: 1.45rem; font-weight: 900; color: #07095a;">{{ number_format($metrics['students_count']) }}</div>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px;">Registered learners</div>
        </div>

        <div style="background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 18px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.76rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Quarterly Grades</span>
                <i data-lucide="award" style="width: 16px; height: 16px; color: #d4af37;"></i>
            </div>
            <div style="font-size: 1.45rem; font-weight: 900; color: #07095a;">{{ number_format($metrics['grades_count']) }}</div>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px;">Encoded subject marks</div>
        </div>

        <div style="background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 18px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.76rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Fee Collections</span>
                <i data-lucide="receipt" style="width: 16px; height: 16px; color: #10b981;"></i>
            </div>
            <div style="font-size: 1.45rem; font-weight: 900; color: #15803d;">₱{{ number_format($metrics['payments_total'], 2) }}</div>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px;">{{ $metrics['payments_count'] }} receipt transaction{{ $metrics['payments_count'] == 1 ? '' : 's' }}</div>
        </div>

        <div style="background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 18px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.76rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Class Schedules</span>
                <i data-lucide="calendar" style="width: 16px; height: 16px; color: #0284c7;"></i>
            </div>
            <div style="font-size: 1.45rem; font-weight: 900; color: #07095a;">{{ number_format($metrics['schedules_count']) }}</div>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px;">Assigned timetable slots</div>
        </div>
    </div>

    {{-- Main Export Modules Grid --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px;">

        {{-- 1. Student Census & Academic History Export --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #eff6ff; color: #1d4ed8; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="user-check" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Student Census &amp; SF10 History</h3>
                        <span style="font-size: 0.76rem; color: #64748b;">Learner records, LRNs, grade levels, general averages &amp; promotion outcomes</span>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #475569; line-height: 1.5; margin: 0 0 16px 0;">
                    Export learner masterlists for the selected academic term, including historical promotion results and parent contact details.
                </p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.data-export.students', ['school_year_id' => $selectedSyId]) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px;">
                    <i data-lucide="download" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'students', 'school_year_id' => $selectedSyId, 'autoprint' => 1]) }}" target="_blank" class="btn" style="background: #ffffff; color: #07095a; border: 1.5px solid #cbd5e1; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="printer" style="width: 14px; height: 14px; color: #07095a;"></i>
                    <span>Print</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'students', 'school_year_id' => $selectedSyId, 'pdf' => 1]) }}" target="_blank" class="btn" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="file-down" style="width: 14px; height: 14px; color: #dc2626;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

        {{-- 2. Academic Grades & Quarterly Marks Export --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #fefce8; color: #ca8a04; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="award" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Quarterly Academic Grades</h3>
                        <span style="font-size: 0.76rem; color: #64748b;">Subject ratings (Q1–Q4), remarks, and encoding faculty details</span>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #475569; line-height: 1.5; margin: 0 0 16px 0;">
                    Download all recorded quarterly grades across elementary subjects for DepEd Form 138/SF9 compilation.
                </p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.data-export.grades', ['school_year_id' => $selectedSyId]) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px;">
                    <i data-lucide="download" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'grades', 'school_year_id' => $selectedSyId, 'autoprint' => 1]) }}" target="_blank" class="btn" style="background: #ffffff; color: #07095a; border: 1.5px solid #cbd5e1; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="printer" style="width: 14px; height: 14px; color: #07095a;"></i>
                    <span>Print</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'grades', 'school_year_id' => $selectedSyId, 'pdf' => 1]) }}" target="_blank" class="btn" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="file-down" style="width: 14px; height: 14px; color: #dc2626;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

        {{-- 3. Tuition & Payments Ledger Export --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #ecfdf5; color: #047857; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="receipt" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Tuition Collections &amp; Payments</h3>
                        <span style="font-size: 0.76rem; color: #64748b;">Official receipts, collection dates, payment methods &amp; remarks</span>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #475569; line-height: 1.5; margin: 0 0 16px 0;">
                    Extract complete financial collections ledger for accounting reconciliation, audits, and official receipt verification.
                </p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.data-export.payments', ['school_year_id' => $selectedSyId]) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px;">
                    <i data-lucide="download" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'payments', 'school_year_id' => $selectedSyId, 'autoprint' => 1]) }}" target="_blank" class="btn" style="background: #ffffff; color: #07095a; border: 1.5px solid #cbd5e1; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="printer" style="width: 14px; height: 14px; color: #07095a;"></i>
                    <span>Print</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'payments', 'school_year_id' => $selectedSyId, 'pdf' => 1]) }}" target="_blank" class="btn" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="file-down" style="width: 14px; height: 14px; color: #dc2626;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

        {{-- 4. Class Schedules & Faculty Timetables Export --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #f0fdfa; color: #0d9488; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="calendar" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Class Schedules &amp; Timetables</h3>
                        <span style="font-size: 0.76rem; color: #64748b;">Weekly subject time slots, room assignments &amp; faculty loads</span>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #475569; line-height: 1.5; margin: 0 0 16px 0;">
                    Export teaching assignments, weekly time slots, and room allocations configured for this term.
                </p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.data-export.schedules', ['school_year_id' => $selectedSyId]) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px;">
                    <i data-lucide="download" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'schedules', 'school_year_id' => $selectedSyId, 'autoprint' => 1]) }}" target="_blank" class="btn" style="background: #ffffff; color: #07095a; border: 1.5px solid #cbd5e1; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="printer" style="width: 14px; height: 14px; color: #07095a;"></i>
                    <span>Print</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'schedules', 'school_year_id' => $selectedSyId, 'pdf' => 1]) }}" target="_blank" class="btn" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="file-down" style="width: 14px; height: 14px; color: #dc2626;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

        {{-- 5. Daily Attendance Logs Export --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #fdf2f8; color: #db2777; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="calendar-check-2" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Daily Attendance Logs</h3>
                        <span style="font-size: 0.76rem; color: #64748b;">Daily attendance markings (Present, Late, Absent, Excused)</span>
                    </div>
                </div>
                <p style="font-size: 0.85rem; color: #475569; line-height: 1.5; margin: 0 0 16px 0;">
                    Extract attendance tracking entries recorded by classroom advisers for institutional compliance.
                </p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.data-export.attendance', ['school_year_id' => $selectedSyId]) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px;">
                    <i data-lucide="download" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'attendance', 'school_year_id' => $selectedSyId, 'autoprint' => 1]) }}" target="_blank" class="btn" style="background: #ffffff; color: #07095a; border: 1.5px solid #cbd5e1; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="printer" style="width: 14px; height: 14px; color: #07095a;"></i>
                    <span>Print</span>
                </a>
                <a href="{{ route('admin.data-export.print', ['type' => 'attendance', 'school_year_id' => $selectedSyId, 'pdf' => 1]) }}" target="_blank" class="btn" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; padding: 8px 14px; font-weight: 800; font-size: 0.82rem; border-radius: 8px; transition: all 0.15s ease;">
                    <i data-lucide="file-down" style="width: 14px; height: 14px; color: #dc2626;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection
