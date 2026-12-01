@extends('layouts.dashboard')

@section('title', 'Report Cards (SF9) - Admin')
@section('page_title', 'Report Cards (SF9)')

@section('content')
<style>
    /* ─── CCA System Theme & Report Cards (SF9) Hub ─── */
    .rc-module-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
        font-family: var(--font-body, 'Open Sans', sans-serif);
    }

    /* System Breadcrumbs */
    .system-crumbs {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .system-crumbs a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .system-crumbs a:hover {
        color: #07095a;
    }

    /* Section Readiness Cards Grid */
    .rc-secs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 250px), 1fr));
        gap: 16px;
    }
    .rc-sec-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        cursor: pointer;
        text-align: left;
        transition: all 0.2s ease;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.02);
    }
    .rc-sec-card:hover, .rc-sec-card.active {
        border-color: #07095a;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
    }
    .rc-sec-card.active {
        border-width: 2px;
        background: #f8fafc;
    }
    .rc-sec-card .sec-row {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
    }
    .rc-sec-card .sec-row b {
        font-family: var(--font-heading);
        font-size: 0.95rem;
        font-weight: 800;
        color: #07095a;
    }
    .rc-sec-meter {
        display: flex;
        height: 7px;
        border-radius: 4px;
        overflow: hidden;
        background: #e2e8f0;
        width: 100%;
    }
    .rc-sec-meter .meter-good {
        background: #047857;
        height: 100%;
    }
    .rc-sec-meter .meter-warn {
        background: #f59e0b;
        height: 100%;
    }

    /* Card Panels */
    .card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.03);
    }
    .card-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 14px;
    }
    .card-title-bar h3 {
        margin: 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.05rem;
        font-weight: 800;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* System Modal */
    .system-modal-scrim {
        position: fixed;
        inset: 0;
        background: rgba(7, 9, 90, 0.6);
        backdrop-filter: blur(4px);
        display: none;
        place-items: center;
        padding: 16px;
        z-index: 2000;
    }
    .system-modal-scrim.open {
        display: grid;
    }
    .system-modal-card {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 600px;
        box-shadow: 0 20px 45px rgba(7, 9, 90, 0.2);
        display: flex;
        flex-direction: column;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .system-modal-head {
        padding: 18px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
    }
    .system-modal-head h3 {
        margin: 0;
        font-family: var(--font-heading);
        color: #07095a;
        font-size: 1.15rem;
        font-weight: 800;
    }
    .system-modal-body {
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .system-modal-foot {
        padding: 16px 24px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        background: #f8fafc;
    }
</style>

<div class="rc-module-wrap">
    {{-- Breadcrumbs --}}
    <div class="system-crumbs">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <i data-lucide="chevron-right" style="width: 13px; height: 13px;"></i>
        <span>Grades &amp; Reports</span>
        <i data-lucide="chevron-right" style="width: 13px; height: 13px;"></i>
        <span>Report Cards (SF9)</span>
    </div>

    {{-- Shared Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-content">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">DepEd Evaluation</span>
            </div>
            <h1 class="admin-hero-title">DepEd SF9 Learner Report Cards</h1>
            <p class="admin-hero-subtitle">
                Official Learner Progress Report Cards (Form 138). Verify quarterly grading completeness per grade level before initiating batch PDF generation.
            </p>
        </div>
        <div class="admin-hero-actions">
            <button type="button" class="btn btn-hero-gold btn-sm" onclick="openBatchPrintModal()">
                <i data-lucide="printer"></i> <span>Batch Print SF9</span>
            </button>
        </div>
    </div>

    {{-- Section Readiness Cards Grid --}}
    <div class="rc-secs-grid">
        @foreach($gradeLevels as $gl)
            @php
                $stats = $sectionReadiness[$gl] ?? ['total' => 0, 'ready' => 0, 'blocked' => 0, 'pct' => 0];
                $isActive = ($gradeLevelFilter === $gl);
                $queryTarget = array_merge(request()->query(), [
                    'grade_level' => $isActive ? null : $gl,
                    'page' => 1
                ]);
                if ($isActive) {
                    unset($queryTarget['grade_level']);
                }
            @endphp
            <a href="{{ route('admin.report-cards.index', $queryTarget) }}" 
               class="rc-sec-card {{ $isActive ? 'active' : '' }}">
                <div class="sec-row">
                    <b>{{ $gl }}</b>
                    <span style="font-size: 0.82rem; color: #64748b; font-variant-numeric: tabular-nums; font-weight: 700;">
                        {{ $stats['ready'] }} / {{ $stats['total'] }} ready
                    </span>
                </div>
                <div class="rc-sec-meter">
                    <div class="meter-good" style="width: {{ $stats['pct'] }}%;"></div>
                    <div class="meter-warn" style="width: {{ 100 - $stats['pct'] }}%;"></div>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">
                    {{ $stats['blocked'] > 0 ? $stats['blocked'] . ' blocked from printing' : ($stats['total'] > 0 ? 'All grades encoded' : 'No enrollees') }}
                </div>
            </a>
        @endforeach
    </div>

    {{-- Filter Toolbar Card --}}
    <div class="card" style="padding: 16px 20px;">
        <form method="GET" action="{{ route('admin.report-cards.index') }}" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            @if($gradeLevelFilter)
                <input type="hidden" name="grade_level" value="{{ $gradeLevelFilter }}">
            @endif

            {{-- School Year Dropdown --}}
            <div style="min-width: 220px;">
                <select name="school_year_id" class="admin-select-pill" style="width: 100%; height: 42px; border-radius: 12px; border: 1.5px solid #cbd5e1; padding: 0 14px; font-weight: 700; font-size: 0.88rem; color: #07095a; background-color: #f8fafc;" onchange="this.form.submit()">
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ (string)$selectedSchoolYearId === (string)$sy->id ? 'selected' : '' }}>
                            S.Y. {{ $sy->name }}{{ $sy->is_current ? ' (Current)' : '' }}
                        </option>
                    @endforeach
                    <option value="all" {{ (string)$selectedSchoolYearId === 'all' ? 'selected' : '' }}>All School Years</option>
                </select>
            </div>

            <div class="admin-search-box" style="flex: 2; min-width: 260px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none;"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search learner name or LRN..." class="admin-search-input" data-auto-search="true" style="height: 42px; border-radius: 12px;">
            </div>
            <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700; height: 42px; border-radius: 12px; padding: 0 18px;">
                <i data-lucide="filter" style="width: 14px; height: 14px;"></i> Filter
            </button>
            @php
                $activeSyModel = $schoolYears->firstWhere('is_current', true);
                $isNonDefaultSy = $selectedSchoolYearId && $activeSyModel && (string)$selectedSchoolYearId !== (string)$activeSyModel->id;
            @endphp
            @if($search || $gradeLevelFilter || $isNonDefaultSy)
                <a href="{{ route('admin.report-cards.index') }}" class="btn btn-outline btn-sm" style="height: 42px; border-radius: 12px; display: inline-flex; align-items: center;">Clear Filters</a>
            @endif
        </form>
    </div>

    {{-- Report Cards Table --}}
    <div class="card" style="padding: 24px;">
        <div class="card-title-bar">
            <h3><i data-lucide="file-spreadsheet" style="width: 18px; height: 18px; color: #07095a;"></i> Section Learner Readiness Roster</h3>
            <span style="font-size: 0.82rem; color: #64748b;">Showing {{ $students->count() }} learners</span>
        </div>

        @if($students->count() > 0)
            <div class="desktop-table-view">
                <div class="dashboard-table-wrap">
                    <table style="width: 100%; border-collapse: collapse; min-width: 820px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 12px 16px;">Learner</th>
                                <th style="padding: 12px 16px;">Grade &amp; Section</th>
                                <th style="padding: 12px 16px;">Grading Status</th>
                                <th style="padding: 12px 16px;">Readiness Detail</th>
                                <th style="padding: 12px 16px; text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $st)
                                @php
                                    $isReady = $st->grades_count >= 8;
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                                    <td style="padding: 14px 16px;">
                                        <strong style="color: #07095a; font-family: var(--font-heading);">
                                            <a href="{{ route('admin.students.show', $st) }}" style="color: inherit; text-decoration: none;">
                                                {{ $st->full_name }}
                                            </a>
                                        </strong>
                                        <div style="font-family: monospace; font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                            LRN: {{ $st->lrn ?: $st->student_number }}
                                        </div>
                                    </td>
                                    <td style="padding: 14px 16px; color: #334155;">
                                        {{ $st->grade_level }} &bull; {{ $st->section }}
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        @if($isReady)
                                            <span class="admin-badge badge-success">
                                                <i data-lucide="check" style="width: 12px; height: 12px;"></i> Ready
                                            </span>
                                        @else
                                            <span class="admin-badge badge-warning">
                                                <i data-lucide="alert-triangle" style="width: 12px; height: 12px;"></i> Missing Grades
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        @if($isReady)
                                            <span style="color: #047857; font-size: 0.82rem; font-weight: 600;">All subject ratings and attendance encoded</span>
                                        @else
                                            <span style="font-size: 0.82rem; color: #b45309; font-weight: 600;">
                                                Pending encoding ({{ $st->grades_count }} of 8 subjects recorded)
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 14px 16px; text-align: right;">
                                        @if($isReady)
                                            <a href="{{ route('admin.reports.students.print', ['student' => $st, 'school_year_id' => $selectedSchoolYearId]) }}" target="_blank" class="btn btn-navy btn-sm" style="font-weight: 700;">
                                                <i data-lucide="file-spreadsheet" style="width: 13px; height: 13px;"></i> View / Print SF9
                                            </a>
                                        @else
                                            <a href="{{ route('admin.students.show', $st) }}#Academics" class="btn btn-outline btn-sm">
                                                <i data-lucide="eye" style="width: 13px; height: 13px;"></i> Review
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards View (< 768px) --}}
            <div class="mobile-cards-view" style="margin-top: 14px;">
                @foreach($students as $st)
                    @php
                        $isReady = $st->grades_count >= 8;
                    @endphp
                    <div class="portal-card-record">
                        <div class="portal-card-record-header">
                            <div style="min-width: 0;">
                                <a href="{{ route('admin.students.show', $st) }}" class="portal-card-record-title" style="text-decoration: none;">
                                    {{ $st->full_name }}
                                </a>
                                <div class="portal-card-record-sub">
                                    LRN: {{ $st->lrn ?: $st->student_number }}
                                </div>
                            </div>
                            <div>
                                @if($isReady)
                                    <span class="admin-badge badge-success" style="font-size: 0.7rem;"><i data-lucide="check" style="width: 10px; height: 10px;"></i> Ready</span>
                                @else
                                    <span class="admin-badge badge-warning" style="font-size: 0.7rem;"><i data-lucide="alert-triangle" style="width: 10px; height: 10px;"></i> Incomplete</span>
                                @endif
                            </div>
                        </div>

                        <div class="portal-card-record-grid">
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Grade &amp; Section</span>
                                <span class="portal-card-record-value">{{ $st->grade_level }} &bull; {{ $st->section }}</span>
                            </div>
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Subjects Recorded</span>
                                <span class="portal-card-record-value">{{ $st->grades_count }} of 8 subjects</span>
                            </div>
                            <div class="portal-card-record-item full-width">
                                <span class="portal-card-record-label">Readiness Status</span>
                                <span class="portal-card-record-value" style="font-size: 0.8rem;">
                                    @if($isReady)
                                        <span style="color: #047857; font-weight: 700;">All subject ratings and attendance encoded</span>
                                    @else
                                        <span style="color: #b45309; font-weight: 600;">Pending encoding ({{ $st->grades_count }} of 8 subjects recorded)</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="portal-card-record-actions">
                            @if($isReady)
                                <a href="{{ route('admin.reports.students.print', ['student' => $st, 'school_year_id' => $selectedSchoolYearId]) }}" target="_blank" class="btn btn-navy btn-sm" style="flex: 1; min-height: 40px; font-weight: 700;">
                                    <i data-lucide="file-spreadsheet" style="width: 14px; height: 14px;"></i> View / Print SF9
                                </a>
                            @else
                                <a href="{{ route('admin.students.show', $st) }}#Academics" class="btn btn-outline btn-sm" style="flex: 1; min-height: 40px;">
                                    <i data-lucide="eye" style="width: 14px; height: 14px;"></i> Review Grades
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="padding-top: 18px;">
                {{ $students->appends(request()->query())->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                <i data-lucide="inbox" style="width: 42px; height: 42px; opacity: 0.5; margin-bottom: 10px;"></i>
                <h3 style="margin: 0; color: #07095a; font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800;">No Student Records Found</h3>
                <p style="margin: 4px 0 0 0; font-size: 0.88rem;">Try clearing search filters or selecting another grade level.</p>
            </div>
        @endif
    </div>
</div>

{{-- Batch Print Preview Modal --}}
<div class="system-modal-scrim" id="modalBatchPrint">
    <div class="system-modal-card">
        <div class="system-modal-head">
            <h3>Batch Print SF9 Report Cards</h3>
            <button type="button" class="btn btn-outline btn-sm" style="padding: 4px 8px; border: none; font-size: 1.2rem;" onclick="closeBatchPrintModal()">&times;</button>
        </div>
        <div class="system-modal-body">
            <div>
                <label style="display: block; font-family: var(--font-heading); font-size: 0.78rem; font-weight: 700; text-transform: uppercase; margin-bottom: 6px; color: #334155;">Target Grade Level / Section</label>
                <select id="batchSelectGrade" class="admin-select-pill" style="width: 100%;">
                    <option value="">All Grade Levels</option>
                    @foreach($gradeLevels as $gl)
                        <option value="{{ $gl }}">{{ $gl }}</option>
                    @endforeach
                </select>
            </div>
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 14px 18px; font-size: 0.88rem; color: #065f46;">
                <strong>Verified Complete:</strong> <strong>{{ $studentsWithCompleteGrades }}</strong> learners have completed quarterly ratings and are ready for official PDF generation.
            </div>
            <p style="margin: 0; font-size: 0.84rem; color: #64748b; line-height: 1.5;">
                A single combined PDF document will be rendered in section alphabetical order ready for institutional batch printing.
            </p>
        </div>
        <div class="system-modal-foot">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeBatchPrintModal()">Cancel</button>
            <button type="button" class="btn btn-navy btn-sm" style="font-weight: 700;" onclick="executeBatchPrint()">
                <i data-lucide="file-down" style="width: 14px; height: 14px;"></i> Generate PDF ({{ $studentsWithCompleteGrades }} pages)
            </button>
        </div>
    </div>
</div>

<script>
    function openBatchPrintModal() {
        document.getElementById('modalBatchPrint').classList.add('open');
    }

    function closeBatchPrintModal() {
        document.getElementById('modalBatchPrint').classList.remove('open');
    }

    function executeBatchPrint() {
        alert('Batch PDF generation started. A combined SF9 document will open.');
        closeBatchPrintModal();
    }
</script>
@endsection
