@extends('layouts.dashboard')

@section('title', 'Enrollment History & ML Model Registry - Admin')
@section('page_title', 'Enrollment History & Model Management')

@section('content')
<style>
    /* ── CCA Analytics & History Styling ── */
    :root {
        --cca-navy: #07095a;
        --cca-navy-dark: #050638;
        --cca-gold: #ffde1b;
        --cca-gold-dark: #d97706;
        --cca-emerald: #059669;
        --cca-crimson: #cf0707;
        --cca-slate: #64748b;
        --cca-bg-subtle: #f8fafc;
        --cca-border: #e2e8f0;
    }

    .history-hero {
        background: linear-gradient(135deg, #07095a 0%, #1a1c6e 100%);
        border-radius: 16px;
        padding: 24px 28px;
        color: #ffffff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.12);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }
    .history-hero::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 220px;
        height: 220px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.18) 0%, rgba(255, 222, 27, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .history-hero h1 {
        color: #ffffff;
        margin: 6px 0 8px 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    /* Executive KPI Grid */
    .history-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .history-kpi-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 18px 20px;
        border: 1px solid var(--cca-border);
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
        display: flex;
        align-items: center;
        gap: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .history-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.06);
    }
    .kpi-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .kpi-label {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 800;
        color: var(--cca-slate);
        margin-bottom: 2px;
    }
    .kpi-number {
        font-family: 'Outfit', sans-serif;
        font-size: 1.45rem;
        font-weight: 900;
        color: var(--cca-navy);
        line-height: 1.2;
    }
    .kpi-subtext {
        font-size: 0.75rem;
        color: var(--cca-slate);
        margin-top: 2px;
    }

    /* Deck 3-Column Layout */
    .history-deck-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }
    .deck-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        padding: 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .deck-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 12px;
    }
    .deck-header h4 {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--cca-navy);
    }

    /* Inputs & Form Elements */
    .form-group-custom {
        margin-bottom: 10px;
    }
    .form-label-custom {
        display: block;
        font-size: 0.74rem;
        font-weight: 800;
        color: #334155;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 4px;
    }
    .input-custom {
        width: 100%;
        padding: 8px 12px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.86rem;
        background: #ffffff;
        color: #0f172a;
        box-sizing: border-box;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .input-custom:focus {
        border-color: var(--cca-navy);
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
    }
    .input-custom::placeholder {
        color: #94a3b8;
    }

    /* Badges & Tables */
    .badge-sy {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 800;
    }
    .badge-sy-current {
        background: #e0e7ff;
        color: #07095a;
        border: 1px solid #c7d2fe;
    }
    .badge-sy-past {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .badge-mape-emerald {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.76rem;
    }
    .badge-mape-amber {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.76rem;
    }
    .status-active-pill {
        background: #ecfdf5;
        color: #065f46;
        border: 1.5px solid #10b981;
        font-weight: 800;
        font-size: 0.74rem;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .status-active-pill::before {
        content: '';
        width: 7px;
        height: 7px;
        background: #059669;
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
    }
    .status-archived-pill {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
        font-weight: 700;
        font-size: 0.74rem;
        padding: 3px 9px;
        border-radius: 999px;
    }

    /* Main Table Container */
    .table-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid var(--cca-border);
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        padding: 22px;
        margin-bottom: 24px;
    }
</style>

<div style="display:flex; flex-direction:column; gap:20px;">

    {{-- HERO HEADER --}}
    <div class="history-hero">
        <div style="position:relative; z-index:2;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom: 8px;">
                <span class="admin-hero-pill">
                    <i data-lucide="cpu" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    Demographic Intelligence &amp; Registry
                </span>
            </div>
            <h1>Enrollment History &amp; ML Model Management</h1>
            <p style="color:rgba(255,255,255,.85); margin:0; font-size:0.92rem; max-width:760px;">
                Review official grade-level census records, calibrate demographic cohort progression parameters, and manage trained Rubix ML forecasting engines for physical room expansion.
            </p>
        </div>
        <div class="admin-hero-actions" style="position:relative; z-index:2;">
            <a class="btn btn-hero-glass btn-sm" href="{{ route('admin.analytics.enrollment-history.export') }}">
                <i data-lucide="download" style="color: #ffde1b;"></i> <span>Export Census CSV</span>
            </a>
            <a class="btn btn-hero-gold btn-sm" href="{{ route('admin.analytics.room-expansion') }}">
                <i data-lucide="trending-up"></i> <span>View Room Forecast &rarr;</span>
            </a>
        </div>
    </div>

    {{-- ALERT NOTIFICATIONS --}}
    @if(session('success'))
        <div style="padding:14px 18px; border-radius:12px; background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; font-weight:600; font-size:0.88rem; display:flex; align-items:center; gap:10px; box-shadow:0 2px 8px rgba(6,95,70,0.06);">
            <i data-lucide="check-circle" style="width:18px; height:18px; color:#059669; flex-shrink:0;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div style="padding:14px 18px; border-radius:12px; background:#fee2e2; border:1px solid #fecaca; color:#991b1b; font-weight:600; font-size:0.88rem; display:flex; align-items:center; gap:10px; box-shadow:0 2px 8px rgba(153,27,27,0.06);">
            <i data-lucide="alert-triangle" style="width:18px; height:18px; color:#cf0707; flex-shrink:0;"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- TOP 4 EXECUTIVE SUMMARY METRIC CARDS --}}
    <div class="history-kpi-grid">
        {{-- Card 1: Active Model Status --}}
        <div class="history-kpi-card">
            <div class="kpi-icon-wrap" style="background: rgba(5, 150, 105, 0.12); color: #059669;">
                <i data-lucide="cpu" style="width:24px; height:24px;"></i>
            </div>
            <div>
                <div class="kpi-label">Active Rubix ML Model</div>
                <div class="kpi-number" style="font-size:1.25rem;">
                    {{ $activeModel ? $activeModel->model_version : 'Baseline Only' }}
                </div>
                <div class="kpi-subtext">
                    @if($activeModel)
                        <span class="badge-mape-emerald">MAPE: {{ number_format($activeModel->validation_mape, 2) }}%</span>
                        <span style="margin-left:4px;">(High Precision)</span>
                    @else
                        <span style="color:#d97706; font-weight:700;">No active trained model</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Card 2: Historical Depth --}}
        <div class="history-kpi-card">
            <div class="kpi-icon-wrap" style="background: rgba(7, 9, 90, 0.08); color: #07095a;">
                <i data-lucide="database" style="width:24px; height:24px;"></i>
            </div>
            <div>
                <div class="kpi-label">Historical Census Depth</div>
                <div class="kpi-number">{{ $schoolYears->count() }} School Years</div>
                <div class="kpi-subtext">
                    <strong>{{ $history->total() }}</strong> total grade census records
                </div>
            </div>
        </div>

        {{-- Card 3: Latest Census Year (Current Baseline) --}}
        <div class="history-kpi-card">
            <div class="kpi-icon-wrap" style="background: rgba(37, 99, 235, 0.1); color: #2563eb;">
                <i data-lucide="calendar-check" style="width:24px; height:24px;"></i>
            </div>
            <div>
                <div class="kpi-label">Latest Census Year</div>
                <div class="kpi-number" style="font-size:1.35rem;">
                    {{ $schoolYears->first() ?? 'N/A' }}
                </div>
                <div class="kpi-subtext">
                    Official baseline for 3-year forecasts
                </div>
            </div>
        </div>

        {{-- Card 4: Model Registry Count --}}
        <div class="history-kpi-card">
            <div class="kpi-icon-wrap" style="background: rgba(217, 119, 6, 0.1); color: #d97706;">
                <i data-lucide="git-branch" style="width:24px; height:24px;"></i>
            </div>
            <div>
                <div class="kpi-label">Model Registry Artifacts</div>
                <div class="kpi-number">{{ $models->count() }} Models</div>
                <div class="kpi-subtext">
                    {{ $activeModel ? '1 Active' : '0 Active' }} &bull; {{ max(0, $models->count() - ($activeModel ? 1 : 0)) }} Archived
                </div>
            </div>
        </div>
    </div>

    {{-- CONTROL DECK: 3 ACTION & CALIBRATION CARDS --}}
    <div class="history-deck-grid">
        
        {{-- DECK 1: ML Training & 1-Click Archiving --}}
        <div class="deck-card">
            <div>
                <div class="deck-header">
                    <div style="width:32px; height:32px; border-radius:8px; background:rgba(7,9,90,0.08); display:flex; align-items:center; justify-content:center; color:#07095a;">
                        <i data-lucide="cpu" style="width:16px; height:16px;"></i>
                    </div>
                    <div>
                        <h4>Model Training &amp; Archiving</h4>
                        <small style="color:var(--cca-slate);">Calibrate Rubix ML on latest census records</small>
                    </div>
                </div>

                <p style="color:#475569; font-size:0.84rem; line-height:1.5; margin:0 0 16px 0;">
                    Trains an actuarial <strong>Demographic Cohort Progression Survival Model</strong> using unscaled Ridge regression ($\alpha=0.2$). Cohorts are preserved from feeder grades with empirical retention rates.
                </p>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:16px;">
                    <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:#07095a; margin-bottom:4px;">
                        End-of-Year Workflow:
                    </div>
                    <div style="font-size:0.8rem; color:#64748b; line-height:1.4;">
                        When a school year finishes, click <strong>Snapshot Current S.Y.</strong> to automatically copy live student rosters into history and retrain Rubix ML without terminal commands.
                    </div>
                </div>
            </div>

            <div style="display:flex; flex-direction:column; gap:8px;">
                <form method="POST" action="{{ route('admin.analytics.enrollment-history.train') }}" style="margin:0;">
                    @csrf
                    <button class="btn btn-primary" type="submit" style="width:100%; justify-content:center; background:#07095a; color:#ffffff; font-weight:700; padding:9px 16px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                        <i data-lucide="zap" style="width:14px; height:14px; color:#ffde1b;"></i> Retrain Rubix ML Model
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.analytics.enrollment-history.snapshot') }}" onsubmit="return confirm('Snapshot active enrolled students from the school portal into historical records and retrain Rubix ML?');" style="margin:0;">
                    @csrf
                    <button class="btn" type="submit" style="width:100%; justify-content:center; background:#fffbeb; color:#b45309; border:1.5px solid #fde68a; font-weight:800; padding:8px 16px; font-size:0.84rem; display:inline-flex; align-items:center; gap:6px; cursor:pointer; border-radius:8px;">
                        <i data-lucide="camera" style="width:14px; height:14px;"></i> 📸 Snapshot Current S.Y. &amp; Retrain
                    </button>
                </form>
            </div>
        </div>

        {{-- DECK 2: CSV Batch Import --}}
        <div class="deck-card">
            <div>
                <div class="deck-header">
                    <div style="width:32px; height:32px; border-radius:8px; background:rgba(37,99,235,0.08); display:flex; align-items:center; justify-content:center; color:#2563eb;">
                        <i data-lucide="file-up" style="width:16px; height:16px;"></i>
                    </div>
                    <div>
                        <h4>Batch Census Import (CSV)</h4>
                        <small style="color:var(--cca-slate);">Bootstrap multi-year pre-system census</small>
                    </div>
                </div>

                <p style="color:#475569; font-size:0.84rem; line-height:1.5; margin:0 0 14px 0;">
                    Upload historical spreadsheets exported from previous school databases or DepEd LIS censuses prior to portal launch.
                </p>

                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px; margin-bottom:14px;">
                    <div style="font-size:0.75rem; font-weight:800; color:#1e40af; text-transform:uppercase; margin-bottom:4px;">
                        Required CSV Columns:
                    </div>
                    <code style="font-size:0.75rem; color:#1e3a8a; background:#dbeafe; padding:2px 6px; border-radius:4px; display:inline-block;">
                        school_year, grade_level, enrolled_count
                    </code>
                    <div style="font-size:0.74rem; color:#3b82f6; margin-top:4px;">
                        Optional: new_enrollees, retained_count, transfer_in_count, transfer_out_count, dropped_count
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.analytics.enrollment-history.import') }}" enctype="multipart/form-data" style="margin:0;">
                @csrf
                <div style="border:1.5px dashed #cbd5e1; border-radius:10px; padding:14px; text-align:center; background:#fafafa; margin-bottom:10px;">
                    <input type="file" name="file" accept=".csv,.txt" required style="width:100%; font-size:0.82rem; cursor:pointer;">
                </div>
                <button class="btn btn-outline" type="submit" style="width:100%; justify-content:center; border:1.5px solid #07095a; color:#07095a; font-weight:800; padding:9px 16px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                    <i data-lucide="upload" style="width:14px; height:14px;"></i> Import Legacy Census
                </button>
            </form>
        </div>

        {{-- DECK 3: Add Single Legacy Census Row --}}
        <div class="deck-card">
            <div>
                <div class="deck-header">
                    <div style="width:32px; height:32px; border-radius:8px; background:rgba(5,150,105,0.08); display:flex; align-items:center; justify-content:center; color:#059669;">
                        <i data-lucide="edit-3" style="width:16px; height:16px;"></i>
                    </div>
                    <div>
                        <h4>Add Legacy Record</h4>
                        <small style="color:var(--cca-slate);">Manually enter past pre-system census</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.analytics.enrollment-history.store') }}" style="margin:0;">
                    @csrf
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom">Past School Year</label>
                            <input class="input-custom" name="school_year" placeholder="e.g. 2024-2025" required>
                            <small style="color:#64748b; font-size:0.71rem; display:block; margin-top:2px;">Past terms only. Active S.Y. ({{ $currentSyName }}) is automated.</small>
                        </div>
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom">Grade Level</label>
                            <select class="input-custom" name="grade_level" required>
                                <option value="">Select Grade</option>
                                @foreach($grades as $grade)
                                    <option value="{{ $grade }}">{{ $grade }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom">Enrolled Count</label>
                            <input class="input-custom" name="enrolled_count" type="number" min="0" placeholder="Total" required>
                        </div>
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom">New Enrollees</label>
                            <input class="input-custom" name="new_enrollees" type="number" min="0" placeholder="New">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; margin-bottom:8px;">
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom" style="font-size:0.68rem;">Retained</label>
                            <input class="input-custom" name="retained_count" type="number" min="0" placeholder="0">
                        </div>
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom" style="font-size:0.68rem;">Transfer In</label>
                            <input class="input-custom" name="transfer_in_count" type="number" min="0" placeholder="0">
                        </div>
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom" style="font-size:0.68rem;">Dropped</label>
                            <input class="input-custom" name="dropped_count" type="number" min="0" placeholder="0">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:12px;">
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom" style="font-size:0.68rem;">Sections</label>
                            <input class="input-custom" name="section_count" type="number" min="0" placeholder="1">
                        </div>
                        <div class="form-group-custom" style="margin:0;">
                            <label class="form-label-custom" style="font-size:0.68rem;">Rooms</label>
                            <input class="input-custom" name="room_count" type="number" min="0" placeholder="1">
                        </div>
                    </div>

                    <button class="btn btn-primary" type="submit" style="width:100%; justify-content:center; background:#07095a; color:#ffde1b; font-weight:800; border:none; padding:9px 16px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                        <i data-lucide="plus-circle" style="width:14px; height:14px;"></i> Save Legacy Row
                    </button>
                </form>
            </div>
        </div>

    </div>

    {{-- LIVE PORTAL OPERATIONAL CENSUS vs HISTORICAL BASELINE MONITOR --}}
    <div style="background: linear-gradient(135deg, #07095a 0%, #0d1b47 100%); border-radius: 14px; padding: 22px 26px; color: white; margin-bottom: 24px; box-shadow: 0 10px 25px -5px rgba(7, 9, 90, 0.25); border: 1px solid rgba(255, 222, 27, 0.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; border-bottom:1px solid rgba(255,255,255,0.12); padding-bottom:16px; margin-bottom:16px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:42px; height:42px; border-radius:10px; background:rgba(255,222,27,0.15); border:1px solid #ffde1b; display:flex; align-items:center; justify-content:center; color:#ffde1b; flex-shrink:0;">
                    <i data-lucide="activity" style="width:22px; height:22px;"></i>
                </div>
                <div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#ffde1b; color:#07095a; font-size:0.7rem; font-weight:900; padding:2px 8px; border-radius:4px; letter-spacing:0.5px;">LIVE OPERATIONAL ROSTER</span>
                        <h3 style="margin:0; font-family:'Outfit', sans-serif; font-size:1.25rem; font-weight:800; color:#ffffff;">
                            S.Y. {{ $currentSyName }} Real-Time Student Census
                        </h3>
                    </div>
                    <small style="color:#94a3b8; font-size:0.82rem;">
                        Authoritative ground-truth tracked dynamically from student registration &amp; admissions
                    </small>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                @if($isCurrentYearArchived)
                    <span style="background:rgba(16,185,129,0.2); border:1px solid #10b981; color:#a7f3d0; font-size:0.78rem; font-weight:800; padding:5px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:5px;">
                        <i data-lucide="check-circle" style="width:13px; height:13px;"></i> Archived into History
                    </span>
                @else
                    <span style="background:rgba(255,222,27,0.15); border:1px solid #ffde1b; color:#ffde1b; font-size:0.78rem; font-weight:800; padding:5px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:5px;">
                        <i data-lucide="radio" style="width:13px; height:13px;"></i> Currently Active (Unfrozen)
                    </span>
                @endif

                <form method="POST" action="{{ route('admin.analytics.enrollment-history.snapshot') }}" onsubmit="return confirm('Freeze current active enrolled students for S.Y. {{ $currentSyName }} into permanent historical census and retrain Rubix ML?');" style="margin:0;">
                    @csrf
                    <input type="hidden" name="school_year" value="{{ $currentSyName }}">
                    <button type="submit" style="background:#ffde1b; color:#07095a; border:none; padding:8px 16px; border-radius:8px; font-weight:800; font-size:0.82rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 4px 14px rgba(255,222,27,0.35);">
                        <i data-lucide="camera" style="width:14px; height:14px;"></i>
                        <span>Snapshot &amp; Archive Current Term</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Live Metrics Grid --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:12px;">
            <div style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:12px 14px;">
                <div style="font-size:0.72rem; color:#94a3b8; text-transform:uppercase; font-weight:800; letter-spacing:0.5px;">Live Total Enrolled</div>
                <div style="font-size:1.6rem; font-weight:900; color:#ffde1b; margin-top:2px;">
                    {{ number_format($liveTotalEnrolled) }}
                </div>
                <div style="font-size:0.75rem; color:#cbd5e1; margin-top:2px;">
                    @if($liveGrowthVsHistorical !== null)
                        <span style="color: {{ $liveGrowthVsHistorical >= 0 ? '#34d399' : '#f87171' }}; font-weight:800;">
                            {{ $liveGrowthVsHistorical >= 0 ? '+' : '' }}{{ $liveGrowthVsHistorical }}%
                        </span>
                        vs {{ $latestHistoricalYear }}
                    @else
                        <span>Base cohort</span>
                    @endif
                </div>
            </div>

            @foreach($grades as $grade)
                @php
                    $gCount = (int) ($liveEnrolledByGrade[$grade] ?? 0);
                    if ($grade === 'Kinder') {
                        $gCount += (int) ($liveEnrolledByGrade['Kindergarten'] ?? 0);
                    }
                @endphp
                <div style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:10px 12px; text-align:center;">
                    <div style="font-size:0.7rem; color:#cbd5e1; font-weight:700;">{{ $grade }}</div>
                    <div style="font-size:1.25rem; font-weight:800; color:#ffffff; margin-top:2px;">
                        {{ number_format($gCount) }}
                    </div>
                    <div style="font-size:0.68rem; color:#94a3b8;">students</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- MAIN TABLE CARD: HISTORICAL ENROLLMENT RECORDS --}}
    <div class="table-card">
        
        {{-- Card Header & Filter Toolbar --}}
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:14px;">
            <div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="background:#e0e7ff; color:#07095a; font-size:0.72rem; font-weight:800; padding:2px 8px; border-radius:4px;">
                        OFFICIAL CENSUS REPOSITORY
                    </span>
                    <h3 style="margin:0; color:#07095a; font-family:'Outfit', sans-serif; font-size:1.2rem; font-weight:800;">
                        Historical Enrollment Census
                    </h3>
                </div>
                <small style="color:#64748b;">Ground truth grade-level census records powering actuarial cohort survival calculations</small>
            </div>

            <div style="display:flex; align-items:center; gap:10px;">
                <span class="badge-sy badge-sy-current" style="padding:5px 14px; border-radius:20px; font-size:0.82rem;">
                    Total: {{ $history->total() }} Record{{ $history->total() === 1 ? '' : 's' }}
                </span>
            </div>
        </div>

        {{-- Filter Bar & Bulk Actions Toolbar --}}
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
            <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin:0;">
                <select name="school_year" class="input-custom" style="width:auto; padding:7px 12px; font-weight:600;">
                    <option value="">All School Years</option>
                    @foreach($schoolYears as $year)
                        <option value="{{ $year }}" @selected(request('school_year') === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                <select name="grade_level" class="input-custom" style="width:auto; padding:7px 12px; font-weight:600;">
                    <option value="">All Grade Levels</option>
                    @foreach($grades as $grade)
                        <option value="{{ $grade }}" @selected(request('grade_level') === $grade)>{{ $grade }}</option>
                    @endforeach
                </select>
                <select name="source_type" class="input-custom" style="width:auto; padding:7px 12px; font-weight:600;">
                    <option value="">All Data Sources</option>
                    <option value="legacy_import" @selected(request('source_type') === 'legacy_import')>Legacy Import (CSV)</option>
                    <option value="manual_legacy" @selected(request('source_type') === 'manual_legacy')>Manual Legacy</option>
                    <option value="system_archived" @selected(request('source_type') === 'system_archived')>System Archived</option>
                </select>
                <button class="btn btn-outline-gold" type="submit" style="padding:7px 14px; font-size:0.84rem; display:inline-flex; align-items:center; gap:4px;">
                    <i data-lucide="filter" style="width:13px; height:13px;"></i> Filter
                </button>
                @if(request()->hasAny(['school_year', 'grade_level', 'source_type']))
                    <a href="{{ route('admin.analytics.enrollment-history') }}" class="btn" style="background:#f1f5f9; color:#475569; border-radius:8px; padding:7px 12px; text-decoration:none; font-size:0.84rem; font-weight:600;">
                        Reset
                    </a>
                @endif
            </form>

            {{-- Bulk Actions Toolbar --}}
            <div id="bulkActionsToolbar" style="display:none; background:#fef2f2; border:1.5px solid #fecaca; padding:6px 14px; border-radius:10px; align-items:center; gap:10px; flex-wrap:wrap;">
                <span id="bulkSelectionCount" style="color:#991b1b; font-weight:800; font-size:0.84rem;">
                    0 selected
                </span>
                <button type="button" id="btnDeleteSelected" style="background:#cf0707; color:#fff; font-weight:700; padding:6px 14px; border-radius:7px; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:6px; font-size:0.82rem; box-shadow:0 2px 6px rgba(207,7,7,0.25);">
                    <i data-lucide="trash-2" style="width:13px; height:13px;"></i>
                    Delete Selected (<span id="btnDeleteSelectedCount">0</span>)
                </button>
                <button type="button" id="btnClearSelection" style="background:#fff; border:1px solid #cbd5e1; color:#475569; font-weight:600; padding:6px 10px; border-radius:7px; cursor:pointer; font-size:0.82rem;">
                    Clear
                </button>
            </div>
        </div>

        {{-- Select all matching filter notice banner (for multi-page selections) --}}
        <div id="selectAllMatchingBanner" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:10px 16px; border-radius:8px; margin-bottom:14px; font-size:0.85rem; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
            <div id="selectAllMatchingText">
                All <strong>{{ $history->count() }}</strong> records on this page are selected.
                @if($history->total() > $history->count())
                    Would you like to select all <strong>{{ $history->total() }}</strong> records matching this filter?
                @endif
            </div>
            @if($history->total() > $history->count())
                <button type="button" id="btnSelectAllInFilter" style="background:#1d4ed8; color:#fff; border:none; padding:5px 12px; border-radius:6px; font-weight:700; font-size:0.79rem; cursor:pointer;">
                    Select All {{ $history->total() }} in Database
                </button>
            @endif
        </div>

        {{-- Hidden Form for Bulk Deletion --}}
        <form id="bulkDeleteForm" method="POST" action="{{ route('admin.analytics.enrollment-history.bulk-destroy') }}" style="display:none;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="delete_all_matching" id="bulkDeleteAllMatching" value="0">
            <input type="hidden" name="filter_school_year" value="{{ request('school_year') }}">
            <input type="hidden" name="filter_grade_level" value="{{ request('grade_level') }}">
            <input type="hidden" name="filter_source_type" value="{{ request('source_type') }}">
            <div id="bulkSelectedIdsContainer"></div>
        </form>

        {{-- Responsive Table Wrap --}}
        <div>
            <div class="desktop-table-view" style="overflow-x:auto;">
                <table class="table" style="width:100%; min-width:1150px; border-collapse:separate; border-spacing:0;">
                    <thead>
                        <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
                            <th style="width:44px; text-align:center; padding:12px 10px;">
                                <input type="checkbox" id="selectAllCheckbox" title="Select all on this page" style="cursor:pointer; width:17px; height:17px; accent-color:#07095a; vertical-align:middle;">
                            </th>
                            <th style="padding:12px 14px;">School Year</th>
                            <th style="padding:12px 14px;">Source &amp; Provenance</th>
                            <th style="padding:12px 14px;">Grade Level</th>
                            <th style="padding:12px 14px; text-align:center; background:#f1f5f9; color:#07095a;">Enrolled</th>
                            <th style="padding:12px 14px; text-align:center;">New</th>
                            <th style="padding:12px 14px; text-align:center;">Retained</th>
                            <th style="padding:12px 14px; text-align:center;">Transfer In</th>
                            <th style="padding:12px 14px; text-align:center;">Transfer Out</th>
                            <th style="padding:12px 14px; text-align:center; color:#cf0707;">Dropped</th>
                            <th style="padding:12px 14px; text-align:center;">Sections</th>
                            <th style="padding:12px 14px; text-align:center;">Rooms</th>
                            <th style="padding:12px 14px; text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($history as $row)
                        @php
                            $isCurrent = $row->school_year === $schoolYears->first();
                        @endphp
                        <tr id="history-row-{{ $row->id }}" style="border-bottom:1px solid #f1f5f9; transition:background-color 0.15s ease;">
                            <td style="text-align:center; vertical-align:middle; padding:12px 10px;">
                                <input type="checkbox" name="ids[]" value="{{ $row->id }}" class="history-row-checkbox" style="cursor:pointer; width:16px; height:16px; accent-color:#07095a; vertical-align:middle;">
                            </td>
                            <td style="padding:12px 14px;">
                                <span class="badge-sy {{ $isCurrent ? 'badge-sy-current' : 'badge-sy-past' }}">
                                    &bull; {{ $row->school_year }}
                                </span>
                            </td>
                            <td style="padding:12px 14px;">
                                @if($row->school_year === $currentSyName)
                                    <span class="badge-sy" style="background:#e0e7ff; color:#07095a; border:1px solid #c7d2fe; font-size:0.73rem; font-weight:800; display:inline-flex; align-items:center; gap:4px;" title="Real-time operational census calibrated with feeder cohort progression">
                                        <i data-lucide="activity" style="width:12px; height:12px; color:#2563eb;"></i> Live Active S.Y.
                                    </span>
                                @elseif($row->isSystemArchived())
                                    <span class="badge-sy" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-size:0.73rem; font-weight:800; display:inline-flex; align-items:center; gap:4px;" title="Archived automatically from active portal enrollees on {{ $row->archived_at?->format('Y-m-d H:i') }}">
                                        <i data-lucide="shield-check" style="width:12px; height:12px;"></i> System Archived
                                    </span>
                                @elseif($row->source_type === 'manual_legacy')
                                    <span class="badge-sy" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:0.73rem; font-weight:700; display:inline-flex; align-items:center; gap:4px;" title="Manual legacy census entry">
                                        <i data-lucide="edit-2" style="width:11px; height:11px;"></i> Manual Legacy
                                    </span>
                                @else
                                    <span class="badge-sy" style="background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; font-size:0.73rem; font-weight:700; display:inline-flex; align-items:center; gap:4px;" title="Imported from legacy batch spreadsheet">
                                        <i data-lucide="file-spreadsheet" style="width:11px; height:11px;"></i> Legacy Import
                                    </span>
                                @endif
                            </td>
                            <td style="padding:12px 14px; font-weight:800; color:#07095a;">
                                {{ $row->grade_level }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; font-weight:800; font-size:1rem; color:#07095a; background:rgba(7,9,90,0.02);">
                                {{ number_format($row->enrolled_count) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#059669; font-weight:700;">
                                {{ number_format($row->new_enrollees) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#475569;">
                                {{ number_format($row->retained_count) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#2563eb;">
                                +{{ number_format($row->transfer_in_count) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#d97706;">
                                -{{ number_format($row->transfer_out_count) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#cf0707; font-weight:700;">
                                {{ number_format($row->dropped_count) }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#475569;">
                                {{ $row->section_count }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; color:#475569;">
                                {{ $row->room_count }}
                            </td>
                            <td style="padding:12px 14px; text-align:right; vertical-align:middle;">
                                <form method="POST" action="{{ route('admin.analytics.enrollment-history.destroy', $row) }}" onsubmit="return confirm('Permanently delete census record for {{ $row->school_year }} {{ $row->grade_level }}?');" style="margin:0; display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm" style="color:#cf0707; background:none; border:none; cursor:pointer; font-weight:700; padding:4px 8px; display:inline-flex; align-items:center; gap:4px;" type="submit" title="Delete record">
                                        <i data-lucide="trash" style="width:13px; height:13px;"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" style="text-align:center; padding:36px; color:#64748b;">
                                <i data-lucide="inbox" style="width:36px; height:36px; margin-bottom:8px; color:#cbd5e1;"></i>
                                <p style="margin:0; font-weight:600;">No historical census records found matching current criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view" style="padding:14px;">
                @forelse($history as $row)
                    @php
                        $isCurrent = $row->school_year === $schoolYears->first();
                    @endphp
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">{{ $row->grade_level }}</div>
                                <div class="portal-card-subtitle">{{ $row->school_year }}</div>
                            </div>
                            <span class="badge-sy {{ $isCurrent ? 'badge-sy-current' : 'badge-sy-past' }}" style="font-size:0.72rem;">
                                {{ $row->school_year }}
                            </span>
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Enrolled Count:</span>
                                <span class="portal-card-value font-bold" style="color:#07095a; font-size:1.05rem;">{{ number_format($row->enrolled_count) }}</span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">New / Retained:</span>
                                <span class="portal-card-value font-semibold">
                                    <span style="color:#059669;">+{{ number_format($row->new_enrollees) }}</span> / 
                                    <span>{{ number_format($row->retained_count) }}</span>
                                </span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Transfer In / Out:</span>
                                <span class="portal-card-value font-semibold">
                                    <span style="color:#2563eb;">+{{ number_format($row->transfer_in_count) }}</span> / 
                                    <span style="color:#d97706;">-{{ number_format($row->transfer_out_count) }}</span>
                                </span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Dropped:</span>
                                <span class="portal-card-value font-bold" style="color:#cf0707;">{{ number_format($row->dropped_count) }}</span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Sections & Rooms:</span>
                                <span class="portal-card-value">{{ $row->section_count }} sections &bull; {{ $row->room_count }} rooms</span>
                            </div>
                        </div>
                        <div class="portal-card-actions" style="margin-top:10px; padding-top:10px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end;">
                            <form method="POST" action="{{ route('admin.analytics.enrollment-history.destroy', $row) }}" onsubmit="return confirm('Permanently delete census record for {{ $row->school_year }} {{ $row->grade_level }}?');" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm" style="color:#cf0707; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; cursor:pointer; font-weight:700; padding:6px 12px; display:inline-flex; align-items:center; gap:4px;" type="submit" title="Delete record">
                                    <i data-lucide="trash" style="width:13px; height:13px;"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:36px; color:#64748b;">
                        <i data-lucide="inbox" style="width:36px; height:36px; margin-bottom:8px; color:#cbd5e1;"></i>
                        <p style="margin:0; font-weight:600;">No historical census records found matching current criteria.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div style="margin-top:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="font-size:0.8rem; color:#64748b;">
                Showing page {{ $history->currentPage() }} of {{ $history->lastPage() }} ({{ $history->total() }} records total)
            </div>
            <div>{{ $history->links() }}</div>
        </div>
    </div>

    {{-- MODEL REGISTRY & ARTIFACT VERSION CONTROL --}}
    <div class="table-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:14px;">
            <div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="background:#fef3c7; color:#b45309; font-size:0.72rem; font-weight:800; padding:2px 8px; border-radius:4px;">
                        AUDIT TRAIL &amp; VERSION CONTROL
                    </span>
                    <h3 style="margin:0; color:#07095a; font-family:'Outfit', sans-serif; font-size:1.2rem; font-weight:800;">
                        Rubix ML Model Registry
                    </h3>
                </div>
                <small style="color:#64748b;">Serialized machine learning models trained on historical cohort datasets</small>
            </div>
            <div>
                <span class="badge-sy badge-sy-past">
                    {{ $models->count() }} Registered Version{{ $models->count() === 1 ? '' : 's' }}
                </span>
            </div>
        </div>

        <div>
            <div class="desktop-table-view" style="overflow-x:auto;">
                <table class="table" style="width:100%; min-width:850px; border-collapse:separate; border-spacing:0;">
                    <thead>
                        <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
                            <th style="padding:12px 14px;">Model Version</th>
                            <th style="padding:12px 14px;">Algorithm</th>
                            <th style="padding:12px 14px; text-align:center;">Train Rows</th>
                            <th style="padding:12px 14px; text-align:center;">Val Rows</th>
                            <th style="padding:12px 14px; text-align:center;">Validation MAPE</th>
                            <th style="padding:12px 14px; text-align:center;">Trained At</th>
                            <th style="padding:12px 14px; text-align:center;">Status</th>
                            <th style="padding:12px 14px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($models as $model)
                        @php
                            $isActive = $model->status === 'active';
                            $mape = $model->validation_mape;
                        @endphp
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:12px 14px;">
                                <code style="font-weight:800; color:#07095a; font-size:0.86rem; background:#f1f5f9; padding:3px 8px; border-radius:6px;">
                                    {{ $model->model_version }}
                                </code>
                            </td>
                            <td style="padding:12px 14px; font-weight:600; color:#334155; font-size:0.84rem;">
                                {{ $model->algorithm }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; font-weight:700; color:#475569;">
                                {{ $model->training_rows }}
                            </td>
                            <td style="padding:12px 14px; text-align:center; font-weight:700; color:#475569;">
                                {{ $model->validation_rows }}
                            </td>
                            <td style="padding:12px 14px; text-align:center;">
                                @if($mape !== null)
                                    <span class="{{ $mape <= 5 ? 'badge-mape-emerald' : 'badge-mape-amber' }}">
                                        {{ number_format($mape, 2) }}%
                                    </span>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                            </td>
                            <td style="padding:12px 14px; text-align:center; font-size:0.82rem; color:#64748b;">
                                {{ optional($model->trained_at)->format('Y-m-d H:i') }}
                            </td>
                            <td style="padding:12px 14px; text-align:center;">
                                @if($isActive)
                                    <span class="status-active-pill">ACTIVE</span>
                                @elseif($model->status === 'validated')
                                    <span class="badge-sy" style="background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe;">VALIDATED</span>
                                @else
                                    <span class="status-archived-pill">SUPERSEDED</span>
                                @endif
                            </td>
                            <td style="padding:12px 14px; text-align:right;">
                                <div style="display:inline-flex; align-items:center; justify-content:flex-end; gap:8px;">
                                    @if(!$isActive)
                                        <form method="POST" action="{{ route('admin.analytics.enrollment-history.activate', $model) }}" onsubmit="return confirm('Activate model version {{ $model->model_version }} as the primary forecasting engine?');" style="margin:0; display:inline;">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-gold" type="submit" style="padding:4px 10px; font-size:0.78rem; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:4px;" title="Activate this model version">
                                                <i data-lucide="check" style="width:12px; height:12px;"></i> Activate
                                            </button>
                                        </form>
                                    @else
                                        <span style="font-weight:800; color:#059669; font-size:0.8rem; display:inline-flex; align-items:center; gap:4px; padding:3px 8px; background:#ecfdf5; border-radius:6px; border:1px solid #a7f3d0;">
                                            <i data-lucide="check-circle" style="width:13px; height:13px;"></i> In Use
                                        </span>
                                    @endif

                                    @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('analytics')))
                                        <button type="button" 
                                                class="btn btn-sm btn-delete-ml-model" 
                                                data-model-id="{{ $model->id }}" 
                                                data-model-version="{{ $model->model_version }}" 
                                                data-algorithm="{{ $model->algorithm }}"
                                                data-is-active="{{ $isActive ? '1' : '0' }}" 
                                                data-delete-url="{{ route('admin.analytics.enrollment-history.models.destroy', $model) }}"
                                                style="padding:4px 8px; font-size:0.78rem; font-weight:700; background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;"
                                                title="Delete Model Artifact">
                                            <i data-lucide="trash-2" style="width:12px; height:12px;"></i>
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center; padding:28px; color:#64748b;">
                                No serialized models registered yet. Click <strong>Retrain Rubix ML Model</strong> above.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view" style="padding:14px;">
                @forelse($models as $model)
                    @php
                        $isActive = $model->status === 'active';
                        $mape = $model->validation_mape;
                    @endphp
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <code style="font-weight:800; color:#07095a; font-size:0.86rem; background:#f1f5f9; padding:3px 8px; border-radius:6px;">
                                    {{ $model->model_version }}
                                </code>
                                <div class="portal-card-subtitle" style="margin-top:4px;">{{ $model->algorithm }}</div>
                            </div>
                            @if($isActive)
                                <span class="status-active-pill" style="font-size:0.7rem;">ACTIVE</span>
                            @elseif($model->status === 'validated')
                                <span class="badge-sy" style="background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; font-size:0.7rem;">VALIDATED</span>
                            @else
                                <span class="status-archived-pill" style="font-size:0.7rem;">SUPERSEDED</span>
                            @endif
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Training / Val:</span>
                                <span class="portal-card-value font-semibold">{{ $model->training_rows }} / {{ $model->validation_rows }} rows</span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Validation MAPE:</span>
                                <span class="portal-card-value font-bold">
                                    @if($mape !== null)
                                        <span class="{{ $mape <= 5 ? 'badge-mape-emerald' : 'badge-mape-amber' }}">
                                            {{ number_format($mape, 2) }}%
                                        </span>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Trained At:</span>
                                <span class="portal-card-value">{{ optional($model->trained_at)->format('Y-m-d H:i') }}</span>
                            </div>
                        </div>
                        <div class="portal-card-actions" style="margin-top:10px; padding-top:10px; border-top:1px solid #f1f5f9; display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap;">
                            @if(!$isActive)
                                <form method="POST" action="{{ route('admin.analytics.enrollment-history.activate', $model) }}" onsubmit="return confirm('Activate model version {{ $model->model_version }} as the primary forecasting engine?');" style="margin:0;">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-gold" type="submit" style="padding:6px 12px; font-size:0.78rem; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:4px;" title="Activate this model version">
                                        <i data-lucide="check" style="width:13px; height:13px;"></i> Activate
                                    </button>
                                </form>
                            @else
                                <span style="font-weight:800; color:#059669; font-size:0.8rem; display:inline-flex; align-items:center; gap:4px; padding:4px 10px; background:#ecfdf5; border-radius:6px; border:1px solid #a7f3d0;">
                                    <i data-lucide="check-circle" style="width:13px; height:13px;"></i> Active Primary
                                </span>
                            @endif

                            @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('analytics')))
                                <button type="button" 
                                        class="btn btn-sm btn-delete-ml-model" 
                                        data-model-id="{{ $model->id }}" 
                                        data-model-version="{{ $model->model_version }}" 
                                        data-algorithm="{{ $model->algorithm }}"
                                        data-is-active="{{ $isActive ? '1' : '0' }}" 
                                        data-delete-url="{{ route('admin.analytics.enrollment-history.models.destroy', $model) }}"
                                        style="padding:6px 12px; font-size:0.78rem; font-weight:700; background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;"
                                        title="Delete Model Artifact">
                                    <i data-lucide="trash-2" style="width:13px; height:13px;"></i>
                                    <span>Delete</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:24px; color:#64748b;">
                        No serialized models registered yet. Click <strong>Retrain Rubix ML Model</strong> above.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Delete Rubix ML Model Modal --}}
    <style>
        .ml-model-del-overlay {
            position: fixed;
            inset: 0;
            background: rgba(7, 9, 90, 0.55);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .ml-model-del-card {
            background: #ffffff;
            border-radius: 14px;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(7, 9, 90, 0.35);
            overflow: hidden;
            border: 1px solid #e2e8f0;
            animation: mlModelDelFade 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes mlModelDelFade {
            from { opacity: 0; transform: scale(0.95) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
    </style>

    <div class="ml-model-del-overlay" id="deleteMlModelModal">
        <div class="ml-model-del-card">
            <div style="padding:18px 22px; border-bottom:1px solid #fee2e2; display:flex; justify-content:space-between; align-items:center; background:#fff5f5;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div style="width:36px; height:36px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <i data-lucide="alert-triangle" style="width:20px; height:20px;"></i>
                    </div>
                    <div>
                        <h3 style="color:#991b1b; margin:0; font-size:1.15rem; font-weight:800;">Delete Rubix ML Model</h3>
                        <p style="margin:2px 0 0; font-size:0.8rem; color:#64748b;">Confirm removal of serialized model artifact</p>
                    </div>
                </div>
                <button type="button" id="closeDeleteMlModelModalBtn" style="background:none; border:none; font-size:1.4rem; color:#64748b; cursor:pointer; line-height:1;" aria-label="Close modal">&times;</button>
            </div>

            <form method="POST" action="" id="deleteMlModelModalForm">
                @csrf
                @method('DELETE')

                <div style="padding:20px 22px;">
                    <p style="margin:0 0 14px; font-size:0.88rem; color:#334155; line-height:1.5;">
                        Are you sure you want to permanently delete this model artifact from the registry?
                    </p>

                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin-bottom:16px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                            <span style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:#64748b; letter-spacing:0.5px;">Version</span>
                            <code id="delete_ml_model_version" style="font-size:0.95rem; font-weight:800; color:#07095a; background:#e2e8f0; padding:2px 8px; border-radius:4px;"></code>
                        </div>
                        <div id="delete_ml_model_algorithm" style="font-size:0.8rem; color:#475569; margin-top:6px; font-weight:600;"></div>
                    </div>

                    {{-- Warning for Active Model --}}
                    <div id="delete_ml_active_warning" style="display:none; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:12px 14px; font-size:0.82rem; color:#991b1b; margin-bottom:14px;">
                        <div style="font-weight:800; display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                            <i data-lucide="alert-octagon" style="width:16px; height:16px;"></i> WARNING: ACTIVE PRODUCTION MODEL
                        </div>
                        <div>This model is currently marked as <strong>ACTIVE</strong> in production. Deleting it will cause forecasts to fall back to heuristic cohort calculations until a new model is trained or activated.</div>
                    </div>

                    {{-- General Info --}}
                    <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px 14px; font-size:0.82rem; color:#92400e; display:flex; gap:10px; align-items:flex-start;">
                        <i data-lucide="info" style="width:16px; height:16px; flex-shrink:0; margin-top:2px;"></i>
                        <div>
                            The serialized model binary on disk and its training metrics in the registry will be permanently deleted.
                        </div>
                    </div>
                </div>

                <div style="padding:14px 22px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-outline" id="cancelDeleteMlModelModalBtn" style="padding:8px 16px; font-size:0.88rem;">Cancel</button>
                    <button type="submit" class="btn" style="background:#dc2626; color:white; border:none; padding:8px 20px; font-size:0.88rem; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                        <i data-lucide="trash-2" style="width:14px; height:14px;"></i>
                        <span>Delete Model Artifact</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

{{-- SCRIPT: BULK DELETE & INTERACTIVE CONTROLS --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.lucide) { lucide.createIcons(); }

    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const rowCheckboxes = Array.from(document.querySelectorAll('.history-row-checkbox'));
    const bulkToolbar = document.getElementById('bulkActionsToolbar');
    const bulkCountSpan = document.getElementById('bulkSelectionCount');
    const btnDeleteSelectedCount = document.getElementById('btnDeleteSelectedCount');
    const btnDeleteSelected = document.getElementById('btnDeleteSelected');
    const btnClearSelection = document.getElementById('btnClearSelection');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const bulkDeleteAllMatching = document.getElementById('bulkDeleteAllMatching');
    const bulkSelectedIdsContainer = document.getElementById('bulkSelectedIdsContainer');
    const selectAllMatchingBanner = document.getElementById('selectAllMatchingBanner');
    const selectAllMatchingText = document.getElementById('selectAllMatchingText');
    const btnSelectAllInFilter = document.getElementById('btnSelectAllInFilter');

    const totalRecords = {{ (int) $history->total() }};
    const pageRecords = rowCheckboxes.length;
    let selectAllInFilterMode = false;

    function updateBulkState() {
        const checkedBoxes = rowCheckboxes.filter(cb => cb.checked);
        const count = checkedBoxes.length;

        // Highlight checked rows
        rowCheckboxes.forEach(cb => {
            const tr = cb.closest('tr');
            if (tr) {
                tr.style.backgroundColor = cb.checked ? '#fef2f2' : '';
            }
        });

        // Update master checkbox state
        if (selectAllCheckbox) {
            if (count === 0) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            } else if (count === pageRecords) {
                selectAllCheckbox.checked = true;
                selectAllCheckbox.indeterminate = false;
            } else {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = true;
            }
        }

        // Toolbar visibility and count
        if (count > 0 || selectAllInFilterMode) {
            bulkToolbar.style.display = 'inline-flex';
            if (selectAllInFilterMode) {
                bulkCountSpan.textContent = `All ${totalRecords} matching records selected`;
                btnDeleteSelectedCount.textContent = totalRecords;
            } else {
                bulkCountSpan.textContent = `${count} selected`;
                btnDeleteSelectedCount.textContent = count;
            }
        } else {
            bulkToolbar.style.display = 'none';
        }

        // Cross-page banner
        if (selectAllMatchingBanner) {
            if (count === pageRecords && pageRecords > 0 && totalRecords > pageRecords && !selectAllInFilterMode) {
                selectAllMatchingBanner.style.display = 'flex';
            } else if (!selectAllInFilterMode) {
                selectAllMatchingBanner.style.display = 'none';
            }
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            selectAllInFilterMode = false;
            rowCheckboxes.forEach(cb => {
                cb.checked = selectAllCheckbox.checked;
            });
            updateBulkState();
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            selectAllInFilterMode = false;
            updateBulkState();
        });
    });

    if (btnClearSelection) {
        btnClearSelection.addEventListener('click', function () {
            selectAllInFilterMode = false;
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            }
            rowCheckboxes.forEach(cb => {
                cb.checked = false;
            });
            if (selectAllMatchingBanner) {
                selectAllMatchingBanner.style.display = 'none';
            }
            updateBulkState();
        });
    }

    if (btnSelectAllInFilter) {
        btnSelectAllInFilter.addEventListener('click', function () {
            selectAllInFilterMode = true;
            if (selectAllMatchingText) {
                selectAllMatchingText.innerHTML = `All <strong>${totalRecords}</strong> records matching the current filter are selected across all pages.`;
            }
            btnSelectAllInFilter.style.display = 'none';
            updateBulkState();
        });
    }

    if (btnDeleteSelected) {
        btnDeleteSelected.addEventListener('click', function () {
            const checkedBoxes = rowCheckboxes.filter(cb => cb.checked);

            if (!selectAllInFilterMode && checkedBoxes.length === 0) {
                alert('Please select at least one record to delete.');
                return;
            }

            if (selectAllInFilterMode) {
                const confirmed = confirm(
                    `⚠️ WARNING: Are you sure you want to permanently delete ALL ${totalRecords} historical enrollment records matching this filter in the database?\n\nThis action CANNOT be undone and will require retraining predictive models.`
                );
                if (!confirmed) return;

                bulkDeleteAllMatching.value = '1';
                bulkSelectedIdsContainer.innerHTML = '';
                bulkDeleteForm.submit();
            } else {
                const count = checkedBoxes.length;
                const confirmed = confirm(
                    `Are you sure you want to permanently delete ${count} selected historical enrollment record(s)?\n\nThis action cannot be undone and will require retraining predictive models.`
                );
                if (!confirmed) return;

                bulkDeleteAllMatching.value = '0';
                bulkSelectedIdsContainer.innerHTML = '';
                checkedBoxes.forEach(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    bulkSelectedIdsContainer.appendChild(input);
                });
                bulkDeleteForm.submit();
            }
        });
    }

    // ML Model Delete Modal handler
    const mlDeleteModal = document.getElementById('deleteMlModelModal');
    const closeMlDeleteModalBtn = document.getElementById('closeDeleteMlModelModalBtn');
    const cancelMlDeleteModalBtn = document.getElementById('cancelDeleteMlModelModalBtn');
    const openMlDeleteBtns = document.querySelectorAll('.btn-delete-ml-model');
    const mlDeleteModalForm = document.getElementById('deleteMlModelModalForm');
    const mlDeleteModalVersion = document.getElementById('delete_ml_model_version');
    const mlDeleteModalAlgorithm = document.getElementById('delete_ml_model_algorithm');
    const mlDeleteActiveWarning = document.getElementById('delete_ml_active_warning');

    if (openMlDeleteBtns.length > 0 && mlDeleteModal) {
        openMlDeleteBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const version = this.dataset.modelVersion;
                const algorithm = this.dataset.algorithm;
                const isActive = this.dataset.isActive === '1';
                const deleteUrl = this.dataset.deleteUrl;

                if (mlDeleteModalVersion) mlDeleteModalVersion.textContent = version;
                if (mlDeleteModalAlgorithm) mlDeleteModalAlgorithm.textContent = algorithm;
                if (mlDeleteModalForm) mlDeleteModalForm.action = deleteUrl;

                if (mlDeleteActiveWarning) {
                    mlDeleteActiveWarning.style.display = isActive ? 'block' : 'none';
                }

                mlDeleteModal.style.display = 'flex';
                if (window.lucide) window.lucide.createIcons();
            });
        });

        const closeMlModal = () => {
            mlDeleteModal.style.display = 'none';
        };

        if (closeMlDeleteModalBtn) closeMlDeleteModalBtn.addEventListener('click', closeMlModal);
        if (cancelMlDeleteModalBtn) cancelMlDeleteModalBtn.addEventListener('click', closeMlModal);
        mlDeleteModal.addEventListener('click', function(e) {
            if (e.target === mlDeleteModal) closeMlModal();
        });
    }
});
</script>
@endsection
