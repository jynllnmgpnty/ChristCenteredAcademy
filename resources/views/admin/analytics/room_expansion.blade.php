@extends('layouts.dashboard')

@section('title', 'Room Expansion & Facility Analytics - Admin')
@section('page_title', 'Room Expansion & Facility Analytics')

@section('content')
<style>
/* ── CCA Room Expansion & Facility Analytics Modernized Design System ── */
.rx-page {
  --cca-navy: #07095a;
  --cca-navy-dark: #030443;
  --cca-navy-light: #1a1f4e;
  --cca-gold: #ffde1b;
  --cca-gold-dark: #d97706;
  --cca-crimson: #cf0707;
  --cca-emerald: #059669;
  --cca-blue: #2563eb;
  --cca-paper: #f8fafc;
  --cca-panel: #ffffff;
  --cca-line: #e2e8f0;
  --cca-muted: #64748b;
  --cca-font-heading: var(--font-heading, 'Montserrat', -apple-system, BlinkMacSystemFont, sans-serif);
  --cca-font-body: var(--font-body, 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif);
  --cca-shadow: 0 4px 20px rgba(7, 9, 90, 0.05);
  --cca-shadow-hover: 0 8px 26px rgba(7, 9, 90, 0.09);

  font-family: var(--cca-font-body);
  color: #1e293b;
  padding-bottom: 40px;
}

.rx-page * { box-sizing: border-box; }

.rx-page h1, .rx-page h2, .rx-page h3, .rx-page h4, .rx-page h5,
.rx-page .kpi-value, .rx-page .kpi-label, .rx-page .btn {
  font-family: var(--cca-font-heading);
}

/* 1. Signature CCA Admin Hero Banner */
.rx-page .admin-hero-banner {
  background: linear-gradient(135deg, #07095a 0%, #030443 60%, #1a1f4e 100%);
  border-radius: 18px;
  padding: 26px 30px;
  color: #ffffff;
  position: relative;
  overflow: hidden;
  box-shadow: 0 10px 30px rgba(7, 9, 90, 0.15);
  margin-bottom: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}
.rx-page .admin-hero-banner::after {
  content: "";
  position: absolute;
  top: -40px;
  right: -40px;
  width: 220px;
  height: 220px;
  background: radial-gradient(circle, rgba(255, 222, 27, 0.12) 0%, transparent 70%);
  border-radius: 50%;
  pointer-events: none;
}
.rx-page .hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 222, 27, 0.15);
  border: 1px solid rgba(255, 222, 27, 0.4);
  padding: 4px 14px;
  border-radius: 999px;
  margin-bottom: 10px;
}
.rx-page .hero-badge span {
  color: #ffde1b;
  font-size: 0.76rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-family: var(--cca-font-heading);
}
.rx-page .hero-title {
  color: #ffffff;
  font-size: clamp(1.4rem, 2.3vw, 1.85rem);
  font-weight: 900;
  margin: 0 0 6px 0;
  letter-spacing: -0.02em;
}
.rx-page .hero-subtitle {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.9rem;
  margin: 0;
  line-height: 1.5;
  max-width: 680px;
}
.rx-page .hero-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  z-index: 2;
}

/* Language Switcher Pill */
.rx-page .lang-switcher-pill {
  display: inline-flex;
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.25);
  border-radius: 999px;
  padding: 3px;
  gap: 2px;
  backdrop-filter: blur(4px);
}
.rx-page .lang-btn {
  background: transparent;
  border: 0;
  color: rgba(255, 255, 255, 0.8);
  font-size: 0.76rem;
  font-weight: 700;
  padding: 5px 12px;
  border-radius: 999px;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-family: var(--cca-font-heading);
}
.rx-page .lang-btn.active {
  background: #ffde1b;
  color: #07095a;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}

/* 2. Unified 4-Tile Master KPI Grid */
.rx-page .master-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
  margin-bottom: 24px;
}
.rx-page .kpi-tile {
  background: #ffffff;
  border-radius: 16px;
  padding: 22px;
  border: 1px solid var(--cca-line);
  box-shadow: var(--cca-shadow);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  position: relative;
  overflow: hidden;
  transition: all 0.25s ease;
}
.rx-page .kpi-tile:hover {
  transform: translateY(-2px);
  box-shadow: var(--cca-shadow-hover);
  border-color: #cbd5e1;
}
.rx-page .kpi-tile::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 4px;
  height: 100%;
  background: #07095a;
}
.rx-page .kpi-tile.accent-blue::before  { background: #2563eb; }
.rx-page .kpi-tile.accent-green::before { background: #059669; }
.rx-page .kpi-tile.accent-gold::before  { background: #d97706; }
.rx-page .kpi-tile.accent-red::before   { background: #cf0707; }

.rx-page .kpi-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 10px;
}
.rx-page .kpi-label {
  color: #64748b;
  font-size: 0.74rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.rx-page .kpi-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.rx-page .kpi-icon svg {
  width: 20px;
  height: 20px;
  stroke: currentColor;
}
.rx-page .kpi-value {
  font-size: 1.9rem;
  font-weight: 900;
  color: #07095a;
  line-height: 1.1;
  margin-bottom: 6px;
  letter-spacing: -0.02em;
}
.rx-page .kpi-subtext {
  font-size: 0.8rem;
  color: #64748b;
  font-weight: 500;
  line-height: 1.45;
}
.rx-page .kpi-subtext strong,
.rx-page .kpi-subtext b {
  color: #1e293b;
  font-weight: 700;
}

/* 3. Methodology Accordion */
.rx-page .how-computed-panel {
  background: #ffffff;
  border: 1px solid var(--cca-line);
  border-radius: 14px;
  margin-bottom: 24px;
  box-shadow: 0 1px 3px rgba(7, 9, 90, 0.03);
  overflow: hidden;
  transition: all 0.2s ease;
}
.rx-page .how-computed-summary {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  cursor: pointer;
  user-select: none;
  background: #fafafa;
  transition: background 0.2s;
}
.rx-page .how-computed-summary:hover {
  background: #f1f5f9;
}
.rx-page .how-computed-body {
  padding: 20px;
  border-top: 1px solid var(--cca-line);
}
.rx-page .formula-step-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}
.rx-page .formula-step-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px;
}
.rx-page .formula-code-badge {
  background: #07095a;
  color: #ffde1b;
  font-family: monospace;
  font-size: 0.82rem;
  font-weight: 700;
  padding: 8px 12px;
  border-radius: 8px;
  margin: 8px 0;
  word-break: break-word;
}

/* 4. Unified Section Cards */
.rx-page .rx-card {
  background: #ffffff;
  border-radius: 16px;
  border: 1px solid var(--cca-line);
  box-shadow: var(--cca-shadow);
  padding: 24px;
  margin-bottom: 24px;
}
.rx-page .rx-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 14px;
  margin-bottom: 18px;
  flex-wrap: wrap;
  gap: 12px;
}

/* Segmented Tab Controls */
.rx-page .segment-switch {
  display: inline-flex;
  background: #f1f5f9;
  border-radius: 999px;
  padding: 3px;
  gap: 2px;
}
.rx-page .segment-switch button {
  border: 0;
  background: transparent;
  padding: 6px 14px;
  border-radius: 999px;
  font-size: 0.76rem;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: var(--cca-font-heading);
}
.rx-page .segment-switch button.active {
  background: var(--cca-navy);
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(7, 9, 90, 0.15);
}

/* Badges & Chips */
.rx-page .room-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 9px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}
.rx-page .change-badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 800;
}
.rx-page .change-badge-pill.positive { background: #ecfdf5; color: #059669; }
.rx-page .change-badge-pill.negative { background: #fee2e2; color: #cf0707; }
.rx-page .change-badge-pill.neutral  { background: #f1f5f9; color: #64748b; }

/* Classroom Grid */
.rx-page .room-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 14px;
}
.rx-page .room-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  transition: all 0.2s ease;
}
.rx-page .room-card:hover {
  background: #ffffff;
  border-color: #cbd5e1;
  box-shadow: 0 4px 12px rgba(7, 9, 90, 0.05);
}

/* Strategy Action Playbooks */
.rx-page .strategy-tabs {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 12px;
}
.rx-page .strategy-tab-btn {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 9px 18px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.82rem;
  color: #64748b;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.2s ease;
}
.rx-page .strategy-tab-btn.active {
  background: #07095a;
  color: #ffffff;
  border-color: #07095a;
  box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);
}

.rx-page .prescription-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 18px;
}
.rx-page .prescription-card {
  background: #ffffff;
  border-radius: 14px;
  border: 1px solid #e2e8f0;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(7, 9, 90, 0.03);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.rx-page .prescription-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}
.rx-page .presc-tag {
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  padding: 3px 8px;
  border-radius: 4px;
  text-transform: uppercase;
}
.rx-page .prescription-title {
  font-size: 1.02rem;
  font-weight: 800;
  color: #07095a;
  margin: 6px 0 8px;
}
.rx-page .prescription-desc {
  font-size: 0.82rem;
  color: #475569;
  line-height: 1.5;
  margin-bottom: 12px;
}
.rx-page .presc-action-list {
  margin: 6px 0 14px 18px;
  font-size: 0.8rem;
  color: #334155;
  line-height: 1.6;
}
.rx-page .presc-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-top: 1px solid #f1f5f9;
  padding-top: 10px;
  font-size: 0.8rem;
}

/* Auto-Insight Banner */
.rx-page .auto-insight-banner {
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  border-radius: 12px;
  padding: 12px 18px;
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 18px;
}

/* Responsive Table */
.rx-page .table-responsive-sticky {
  overflow-x: auto;
  border-radius: 12px;
  border: 1px solid var(--cca-line);
}
.rx-page .table-sticky-pinned {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
}
.rx-page .table-sticky-pinned th {
  background: #f8fafc;
  color: #475569;
  font-weight: 800;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 11px 14px;
  border-bottom: 1px solid var(--cca-line);
  white-space: nowrap;
}
.rx-page .table-sticky-pinned td {
  padding: 11px 14px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  white-space: nowrap;
}
.rx-page .table-sticky-pinned tr:last-child td {
  border-bottom: 0;
}
.rx-page .table-sticky-pinned tr:hover td {
  background: #f8fafc;
}

/* Tooltip Wrap */
.rx-page .status-tooltip-wrap {
  position: relative;
  display: inline-block;
}
.rx-page .status-tooltip-wrap:hover .status-tooltip-text {
  opacity: 1;
  visibility: visible;
  transform: translateX(-50%) translateY(-6px);
}
.rx-page .status-tooltip-text {
  position: absolute;
  bottom: 100%;
  left: 50%;
  transform: translateX(-50%) translateY(0);
  background: #07095a;
  color: #ffffff;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 0.72rem;
  font-weight: 600;
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  transition: all 0.2s ease;
  z-index: 50;
  pointer-events: none;
  box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
}

/* Responsive Media Queries */
@media (max-width: 1100px) {
  .rx-page .master-kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .rx-page .formula-step-grid { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .rx-page .master-kpi-grid { grid-template-columns: 1fr; }
  .rx-page .admin-hero-banner { padding: 20px; }
  .rx-page .hero-actions { width: 100%; }
}
</style>

<div class="rx-page">

  {{-- 1. Signature CCA Admin Hero Banner --}}
  <div class="admin-hero-banner">
    <div style="position: relative; z-index: 2; max-width: 780px;">
      <div class="hero-badge">
        <i data-lucide="cpu" style="width: 14px; height: 14px; color: #ffde1b;"></i>
        <span>Enrollment Forecasting • DepEd 1:30 Standard</span>
      </div>
      <h1 class="hero-title">Room Expansion &amp; Facility Analytics</h1>
      <p class="hero-subtitle">
        Descriptive campus inventory, trained-model forecasting, and prescriptive high-surge vs. low-enrollment strategies for Christ Centered Academy.
      </p>
    </div>

    <div class="admin-hero-actions hero-actions">
      {{-- Academic Year Selector --}}
      @if(isset($availableSchoolYears) && $availableSchoolYears->count() > 0)
        <select id="sySelect" onchange="window.location.href='{{ route('admin.analytics.room-expansion') }}?school_year_id=' + this.value" style="background: rgba(255,255,255,0.15); color: #ffffff; border: 1.5px solid rgba(255,255,255,0.3); border-radius: 999px; padding: 9px 18px; font-weight: 700; font-size: 0.84rem; cursor: pointer; outline: none; backdrop-filter: blur(4px);">
          @foreach($availableSchoolYears as $sy)
            <option value="{{ $sy->id }}" style="color: #07095a; background: #ffffff;" {{ (isset($selectedSchoolYear) && $selectedSchoolYear && $selectedSchoolYear->id == $sy->id) || (!isset($selectedSchoolYear) && $sy->is_current) ? 'selected' : '' }}>
              S.Y. {{ $sy->name }} {{ $sy->is_current ? '(Active Term)' : ($sy->isPast() ? '(Archived)' : '') }}
            </option>
          @endforeach
        </select>
      @endif

      {{-- Bilingual Language Switcher --}}
      <div class="lang-switcher-pill">
        <button type="button" class="lang-btn active" id="langBtnEn" onclick="switchLanguage('en')">
          <span>🇺🇸</span> English
        </button>
        <button type="button" class="lang-btn" id="langBtnTl" onclick="switchLanguage('tl')">
          <span>🇵🇭</span> Tagalog
        </button>
      </div>

      {{-- Add Classroom Action --}}
      <button type="button" class="btn btn-hero-gold btn-sm" onclick="document.getElementById('addRoomModal').style.display='flex'">
        <i data-lucide="plus"></i> <span data-i18n="btn_add_room">Add Classroom</span>
      </button>

      {{-- Print Strategic Proposal Action --}}
      <a id="exportProposalBtn" href="{{ route('admin.analytics.room-expansion.proposal', ['school_year_id' => $selectedSchoolYear?->id]) }}" target="_blank" class="btn btn-hero-glass btn-sm">
        <i data-lucide="printer" style="color: #ffde1b;"></i> <span data-i18n="btn_print_proposal">Print Proposal</span>
      </a>
    </div>
  </div>

  {{-- Historical Term Alert Banner --}}
  @if(isset($selectedSchoolYear) && $selectedSchoolYear && ($selectedSchoolYear->isPast() || !$selectedSchoolYear->is_current))
    <div style="background: #fffbeb; border: 1px solid #fef08a; border-left: 4px solid #eab308; padding: 12px 18px; border-radius: 12px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
      <div style="display: flex; align-items: center; gap: 10px;">
        <i data-lucide="archive" style="width: 20px; height: 20px; color: #ca8a04;"></i>
        <span style="font-size: 0.88rem; color: #854d0e; font-weight: 600;">
          Viewing Historical Facility Analytics for <strong>S.Y. {{ $selectedSchoolYear->name }}</strong>. Simulation runs against this historical cohort baseline.
        </span>
      </div>
      @php
        $activeSy = isset($availableSchoolYears) ? $availableSchoolYears->firstWhere('is_current', true) : null;
      @endphp
      @if($activeSy)
        <a href="{{ route('admin.analytics.room-expansion', ['school_year_id' => $activeSy->id]) }}" style="color: #07095a; font-size: 0.82rem; font-weight: 800; text-decoration: underline;">
          Return to Active Term (S.Y. {{ $activeSy->name }}) &rarr;
        </a>
      @endif
    </div>
  @endif

  <div id="liveAlertContainer"></div>

  {{-- Model Training Context Strip --}}
  <div style="margin-bottom: 22px; padding: 12px 18px; border-radius: 12px; border: 1px solid {{ ($analytics['model']['status'] ?? 'baseline') === 'trained' ? '#a7f3d0' : '#fde68a' }}; background: {{ ($analytics['model']['status'] ?? 'baseline') === 'trained' ? '#ecfdf5' : '#fffbeb' }}; color: {{ ($analytics['model']['status'] ?? 'baseline') === 'trained' ? '#065f46' : '#92400e' }}; font-size: 0.84rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
    <div>
      <strong>{{ ($analytics['model']['status'] ?? 'baseline') === 'trained' ? 'Trained Rubix ML forecast' : 'Baseline forecast' }}</strong>
      @if(($analytics['model']['status'] ?? 'baseline') === 'trained')
        — {{ $analytics['model']['algorithm'] }}, validation MAPE {{ number_format((float) $analytics['model']['validation_mape'], 2) }}%, trained {{ $analytics['model']['trained_at'] }}.
      @else
        — import at least three school years and run <code>php artisan analytics:train-enrollment --activate</code> to enable trained predictions.
      @endif
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
      <span style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: #475569;">Baseline Source:</span>
      <span class="room-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; font-weight: 800;">
        {{ $analytics['descriptive']['baseline_source'] ?? 'Official Census' }}
      </span>
    </div>
  </div>

  @if(session('success'))
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; font-weight: 600; font-size: 0.88rem;">
      <div style="display: flex; align-items: center; gap: 8px;">
        <i data-lucide="check-circle" style="width: 18px; height: 18px; color: #059669;"></i>
        <span>{{ session('success') }}</span>
      </div>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:#065f46; cursor:pointer; font-size:1.2rem;">&times;</button>
    </div>
  @endif

  @if(isset($errors) && $errors->any())
    <div style="background: #fee2e2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 600; font-size: 0.88rem;">
      <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
        <i data-lucide="alert-triangle" style="width: 18px; height: 18px; color: #cf0707;"></i>
        <span>Please check the errors below:</span>
      </div>
      <ul style="margin: 0; padding-left: 20px; font-size: 0.82rem; font-weight: 500;">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- 2. Unified 4-Tile Master Executive KPI Grid (Eliminating the 8-card duplicate sprawl) --}}
  <div class="master-kpi-grid">
    {{-- Tile 1: Active Campus Rooms & Seating --}}
    <div class="kpi-tile accent-blue">
      <div>
        <div class="kpi-header">
          <span class="kpi-label">Active Campus Rooms</span>
          <div class="kpi-icon" style="background:#eff6ff;color:#2563eb;">
            <i data-lucide="building-2"></i>
          </div>
        </div>
        <div class="kpi-value">
          <span id="kpiTotalRooms">{{ $analytics['descriptive']['total_physical_rooms'] }}</span>
          <span style="font-size:1rem;color:#64748b;font-weight:700;">Rooms</span>
        </div>
        <div class="kpi-subtext">
          <i data-lucide="layers" style="width:13px;height:13px;color:#2563eb;display:inline-block;vertical-align:middle;"></i>
          <span id="kpiTotalSeats">{{ $analytics['descriptive']['total_seating_capacity'] }} total seats</span>
          <span style="display:block;margin-top:2px;font-size:0.75rem;color:#94a3b8;">Benchmark: {{ $capacity }} Pupils/Room</span>
        </div>
      </div>
    </div>

    {{-- Tile 2: Current Enrolled Population --}}
    <div class="kpi-tile accent-gold">
      <div>
        <div class="kpi-header">
          <span class="kpi-label" data-i18n="card_current_title">Total Current Students</span>
          <div class="kpi-icon" style="background:#fffbeb;color:#d97706;">
            <i data-lucide="users"></i>
          </div>
        </div>
        <div class="kpi-value">
          <span id="kpiActiveStudents">{{ $analytics['descriptive']['total_active_students'] }}</span>
          <span id="summaryTotalCurrent" style="display:none;">{{ $analytics['descriptive']['total_active_students'] }}</span>
          <span style="font-size:1rem;color:#64748b;font-weight:700;">Pupils</span>
        </div>
        <div class="kpi-subtext">
          <i data-lucide="pie-chart" style="width:13px;height:13px;color:#d97706;display:inline-block;vertical-align:middle;"></i>
          <span>Current Utilization: <strong id="kpiOverallUtil">{{ $analytics['descriptive']['overall_utilization'] }}%</strong></span>
          <span style="display:block;margin-top:2px;font-size:0.75rem;color:#475569;" data-i18n="card_current_sub">Enrolled across 7 grade levels (Kinder–G6)</span>
        </div>
      </div>
    </div>

    {{-- Tile 3: 3-Year Projected Horizon --}}
    <div class="kpi-tile accent-green">
      <div>
        <div class="kpi-header">
          <span class="kpi-label" data-i18n="card_projected_title">Total Projected (Year 3)</span>
          <div class="kpi-icon" style="background:#ecfdf5;color:#059669;">
            <i data-lucide="trending-up"></i>
          </div>
        </div>
        <div class="kpi-value">
          <span id="summaryTotalProjectedY3">{{ $analytics['predictive']['projected_year_3'] }}</span>
          <span id="kpiYear3Projected" style="display:none;">{{ $analytics['predictive']['projected_year_3'] }} pupils</span>
          <span class="change-badge-pill {{ ($analytics['predictive']['summary_cards']['change_y3'] ?? 0) >= 0 ? 'positive' : 'negative' }}" id="summaryY3ChangePill" style="font-size:0.75rem;vertical-align:middle;">
            {{ ($analytics['predictive']['summary_cards']['change_y3'] ?? 0) >= 0 ? '+' : '' }}{{ $analytics['predictive']['summary_cards']['change_y3'] ?? 0 }} ({{ ($analytics['predictive']['summary_cards']['change_y3'] ?? 0) >= 0 ? '+' : '' }}{{ $analytics['predictive']['summary_cards']['change_y3_pct'] ?? 0 }}%) {{ $analytics['predictive']['summary_cards']['change_y3_arrow'] ?? '↑' }}
          </span>
        </div>
        <div class="kpi-subtext">
          <i data-lucide="calendar" style="width:13px;height:13px;color:#059669;display:inline-block;vertical-align:middle;"></i>
          <span data-i18n="card_projected_sub">Horizon: {{ $analytics['predictive']['school_years']['year_3'] }}</span>
          <span style="display:block;margin-top:2px;font-size:0.75rem;color:#475569;">
            <strong id="summaryNearOverCount">{{ $analytics['predictive']['summary_cards']['grades_near_or_over_count'] ?? 0 }}</strong> <span data-i18n="label_grades_word">Grades</span> Near / Over Cap (<span id="summaryNearOverList">{{ !empty($analytics['predictive']['summary_cards']['grades_near_or_over_list']) ? implode(', ', $analytics['predictive']['summary_cards']['grades_near_or_over_list']) : 'All grades within safe limit (<80%)' }}</span>)
          </span>
        </div>
      </div>
    </div>

    {{-- Tile 4: Peak Room Deficit & Strategic Investment --}}
    <div class="kpi-tile {{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? 'accent-red' : 'accent-green' }}">
      <div>
        <div class="kpi-header">
          <span class="kpi-label" data-i18n="card_rooms_needed_title">Additional Rooms Needed</span>
          <div class="kpi-icon" style="background:{{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? '#fee2e2' : '#ecfdf5' }};color:{{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? '#cf0707' : '#059669' }};">
            <i data-lucide="door-open"></i>
          </div>
        </div>
        <div class="kpi-value" style="color:{{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? '#cf0707' : '#059669' }};">
          <span id="kpiPeakDeficit">{{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? '+' . $analytics['predictive']['peak_room_deficit'] . ' Rooms' : '0 Deficit' }}</span>
          <span id="summaryRoomsNeededVal" style="display:none;">{{ ($analytics['predictive']['peak_room_deficit'] ?? 0) > 0 ? '+' . $analytics['predictive']['peak_room_deficit'] . ' Rooms' : '0 Rooms Needed' }}</span>
        </div>
        <div class="kpi-subtext">
          <i data-lucide="wallet" style="width:13px;height:13px;color:#07095a;display:inline-block;vertical-align:middle;"></i>
          <span>Est. CapEx: <strong>₱<span id="kpiGrandCapex">{{ number_format($analytics['prescriptive']['financial_capex']['grand_total_capex']) }}</span></strong></span>
          <span id="kpiTeacherOpex" style="display:block;margin-top:2px;font-size:0.75rem;color:#475569;">+ ₱{{ number_format($analytics['prescriptive']['financial_capex']['teacher_annual_opex']) }}/yr Staff OpEx</span>
          <span id="kpiSentimentScore" style="display:none;">{{ $analytics['descriptive']['sentiment_snapshot']['satisfaction_index'] !== null ? $analytics['descriptive']['sentiment_snapshot']['satisfaction_index'] . '%' : 'N/A' }}</span>
        </div>
      </div>
    </div>
  </div>

  {{-- 3. Methodology Accordion: "How Projections Are Computed" --}}
  <details class="how-computed-panel" id="howComputedPanel">
    <summary class="how-computed-summary">
      <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center;">
          <i data-lucide="help-circle" style="width: 20px; height: 20px;"></i>
        </div>
        <div>
          <span style="font-size: 1.02rem; font-weight: 800; color: #07095a;" data-i18n="how_title">
            How Projections Are Computed
          </span>
          <div style="font-size: 0.78rem; color: #64748b; font-weight: 600;" data-i18n="how_subtitle">
            Demographic Cohort Progression Survival Model &bull; Standard Capacity: 25 Pupils/Room
          </div>
        </div>
      </div>
      <div style="display: flex; align-items: center; gap: 8px;">
        <span style="font-size: 0.78rem; font-weight: 800; color: #2563eb; background: #eff6ff; padding: 4px 12px; border-radius: 999px;" data-i18n="how_click_toggle">
          Click to Expand / Collapse
        </span>
        <i data-lucide="chevron-down" style="width: 18px; height: 18px; color: #64748b;"></i>
      </div>
    </summary>
    <div class="how-computed-body">
      <div style="font-size: 0.88rem; color: #334155; line-height: 1.6; margin-bottom: 16px;" data-i18n="how_intro">
        Christ Centered Academy utilizes an actuarial <strong>Demographic Cohort Progression Survival Model</strong>. Rather than guessing grade populations independently, each student cohort is strictly tracked as they graduate from one grade into the next year-by-year, adjusted for empirical retention and net transferees.
      </div>

      <div class="formula-step-grid">
        <div class="formula-step-card">
          <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #0284c7; letter-spacing: 0.05em;" data-i18n="formula_kinder_label">
            1. Kindergarten New-Intake Formula
          </div>
          <div class="formula-code-badge">
            Kinder(t+1) = Baseline Intake × (1 + Growth Rate)
          </div>
          <p style="font-size: 0.82rem; color: #64748b; margin: 0; line-height: 1.5;" data-i18n="formula_kinder_desc">
            Kindergarten has no prior grade feeder. Its population is estimated from historical incoming enrollment (avg. 16 pupils) multiplied by the annual scenario growth rate.
          </p>
        </div>

        <div class="formula-step-card">
          <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #059669; letter-spacing: 0.05em;" data-i18n="formula_grade_label">
            2. Grades 1 to 6 Progression Formula
          </div>
          <div class="formula-code-badge">
            Grade N(t+1) = [Grade (N-1)(t) × Retention Rate] + Net Transferees
          </div>
          <p style="font-size: 0.82rem; color: #64748b; margin: 0; line-height: 1.5;" data-i18n="formula_grade_desc">
            Each advancing cohort passes into the next grade level with an empirical retention rate (96.2%), plus net historical lateral transferees.
          </p>
        </div>

        <div class="formula-step-card">
          <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #d97706; letter-spacing: 0.05em;" data-i18n="formula_example_label">
            3. Plain-Language Worked Example (Grade 2)
          </div>
          <div class="formula-code-badge" style="background: #1e293b; color: #38bdf8;">
            Grade 1 (20 pupils) × 95% retention + 0 transferees = 19 pupils in Grade 2
          </div>
          <p style="font-size: 0.82rem; color: #64748b; margin: 0; line-height: 1.5;" data-i18n="formula_example_desc">
            If Grade 1 currently has 20 students, roughly 19 students advance to Grade 2 next school year. Cohorts are conserved and do not drop abruptly.
          </p>
        </div>
      </div>

      <div style="margin-top: 18px; padding-top: 14px; border-top: 1px dashed #e2e8f0; display: flex; flex-wrap: wrap; gap: 20px; font-size: 0.82rem; color: #475569;">
        <div>
          <strong style="color: #07095a;" data-i18n="meta_retention_label">Empirical Retention Rate:</strong>
          <span class="room-badge" style="background:#ecfdf5; color:#059669; font-weight:800;">96.2% Campus Average</span>
        </div>
        <div>
          <strong style="color: #07095a;" data-i18n="meta_history_label">Historical Census Depth:</strong>
          <span class="room-badge" style="background:#eff6ff; color:#2563eb; font-weight:800;">4 School Years (2023–2027)</span>
        </div>
        <div>
          <strong style="color: #07095a;" data-i18n="meta_capacity_label">Classroom Capacity Benchmark:</strong>
          <span class="room-badge" style="background:#fef3c7; color:#b45309; font-weight:800;">25 Pupils / Room</span>
        </div>
      </div>
    </div>
  </details>

  {{-- 4. Consolidated Descriptive Facilities Console (Tier 1) --}}
  <div class="rx-card">
    <div class="rx-card-header">
      <div>
        <h4 style="margin: 0; color: #07095a; font-weight: 800; font-size: 1.05rem;" id="facilityViewHeaderTitle">
          Tier 1: Current Enrollment &amp; Capacity Baseline
        </h4>
        <small style="color: #64748b;" id="facilityViewHeaderSubtitle">Descriptive state of active enrollments vs physical classroom allocations</small>
      </div>

      <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        <div class="segment-switch">
          <button class="active" id="btnShowBaseline" onclick="switchFacilityTab('baseline')">Grade Capacity Baseline</button>
          <button id="btnShowRooms" onclick="switchFacilityTab('rooms')">Classroom Inventory ({{ $analytics['descriptive']['classrooms_inventory']->count() }})</button>
        </div>

        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('addRoomModal').style.display='flex'" style="background:#07095a; color:#ffde1b; font-weight:800; padding: 6px 14px; font-size: 0.78rem; border-radius: 8px;">
          <i data-lucide="plus" style="width: 13px; height: 13px;"></i> Add Room
        </button>
      </div>
    </div>

    {{-- Sub-view 1: Grade Capacity Baseline Table --}}
    <div id="facilityBaselineView">
      <div class="table-responsive-sticky">
        <table class="table-sticky-pinned">
          <thead>
            <tr>
              <th style="padding: 12px 14px;">Grade Level</th>
              <th style="text-align: center; padding: 12px 14px;">Active Rooms</th>
              <th style="text-align: center; padding: 12px 14px;">{{ $analytics['predictive']['school_years']['current'] }}<br><small style="font-weight: 600; color: #64748b;">Current Enrolled</small></th>
              <th style="text-align: center; padding: 12px 14px;">Room Capacity</th>
              <th style="text-align: center; padding: 12px 14px;">Utilization</th>
              <th style="text-align: right; padding: 12px 14px;">Capacity Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach($analytics['descriptive']['grade_breakdown'] as $grade => $stats)
              <tr>
                <td style="font-weight: 800; color: #07095a; padding: 12px 14px;">{{ $grade }}</td>
                <td style="text-align: center; padding: 12px 14px;">{{ $stats['active_rooms'] }}</td>
                <td style="text-align: center; font-weight: 800; padding: 12px 14px;">{{ $stats['current_enrolled'] }}</td>
                <td style="text-align: center; padding: 12px 14px;">{{ $stats['seating_capacity'] }}</td>
                <td style="text-align: center; font-weight: 700; padding: 12px 14px;">{{ $stats['utilization_pct'] }}%</td>
                <td style="text-align: right; padding: 12px 14px;">
                  <span class="room-badge" style="background: {{ $stats['status_color'] }}15; color: {{ $stats['status_color'] }}; border: 1.5px solid {{ $stats['status_color'] }}40;">
                    {{ $stats['status_badge'] }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    {{-- Sub-view 2: Classroom Inventory Card Grid --}}
    <div id="facilityRoomsView" style="display: none;">
      <div class="room-grid" id="classroomGrid">
        @forelse($analytics['descriptive']['classrooms_inventory'] as $room)
          <div class="room-card" id="room-card-{{ $room->id }}">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
              <div>
                <span style="font-size:0.95rem; font-weight:800; color:#07095a;" id="room-title-{{ $room->id }}">{{ $room->room_number }}</span>
                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;" id="room-bldg-{{ $room->id }}">{{ $room->building }}</div>
              </div>
              <span class="room-badge" id="room-badge-{{ $room->id }}" style="background: {{ $room->status === 'active' ? '#ecfdf5' : ($room->status === 'maintenance' ? '#fef3c7' : '#fee2e2') }}; color: {{ $room->status === 'active' ? '#059669' : ($room->status === 'maintenance' ? '#b45309' : '#cf0707') }};">
                {{ ucfirst(str_replace('_', ' ', $room->status)) }}
              </span>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin: 8px 0; font-weight: 700;">
              <span style="color: #07095a;" id="room-grade-{{ $room->id }}">Grade: {{ $room->grade_level ?? 'Multi-purpose' }}</span>
              <span style="color: #b45309;" id="room-cap-{{ $room->id }}">Cap: {{ $room->capacity }} seats</span>
            </div>

            @if(!empty($room->notes))
              <div style="font-size: 0.74rem; color: #64748b; font-style: italic; margin-bottom: 8px;" id="room-notes-{{ $room->id }}">
                {{ Str::limit($room->notes, 60) }}
              </div>
            @endif

            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #f1f5f9;">
              <button type="button" class="btn btn-sm btn-edit-room" data-room='@json($room)' onclick='openEditRoomModal(this)' title="Edit Classroom" style="padding: 4px 10px; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; color: #07095a; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer;">
                <i data-lucide="edit-3" style="width: 12px; height: 12px; vertical-align: middle;"></i> Edit
              </button>

              <form method="POST" action="{{ route('admin.analytics.room-expansion.rooms.destroy', $room) }}" onsubmit="return confirm('Are you sure you want to remove classroom {{ $room->room_number }}? This will permanently delete the facility record.');" style="margin: 0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm" title="Remove Classroom" style="padding: 4px 10px; font-size: 0.75rem; font-weight: 700; background: #fee2e2; color: #cf0707; border: 1px solid #fecaca; border-radius: 6px; cursor: pointer;">
                  <i data-lucide="trash-2" style="width: 12px; height: 12px; vertical-align: middle;"></i> Remove
                </button>
              </form>
            </div>
          </div>
        @empty
          <div style="grid-column: 1 / -1; text-align: center; padding: 24px; color: #64748b;">
            No classrooms recorded yet.
          </div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- 5. Predictive 3-Year Forecast & Matrix (Tier 2) --}}
  <div class="rx-card">
    <div class="rx-card-header">
      <div>
        <div style="display: flex; align-items: center; gap: 8px;">
          <span style="background: #e0e7ff; color: #07095a; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 4px;">
            RUBIX ML REGRESSOR
          </span>
          <h4 style="margin: 0; color: #07095a; font-weight: 800;" data-i18n="tier2_title">
            Tier 2: Predictive 3-Year Enrollment &amp; Room Demand
          </h4>
        </div>
        <small style="color: #64748b;" data-i18n="tier2_subtitle">Cohort progression survival model projected forward across 3 academic cycles</small>
      </div>

      <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
        {{-- Historical Range Selector --}}
        <div style="display: flex; align-items: center; gap: 6px;">
          <span style="font-size: 0.74rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">History:</span>
          <div class="segment-switch" id="rxHistorySwitch">
            <button type="button" data-h="0">Current Only</button>
            <button type="button" class="active" data-h="1">1 Past Yr</button>
            <button type="button" data-h="2">2 Past Yrs</button>
            <button type="button" data-h="3">3 Past Yrs</button>
            <button type="button" data-h="all">All Past</button>
          </div>
        </div>

        {{-- Toggle Line vs Bar Chart --}}
        <div class="segment-switch">
          <button type="button" class="active" id="btnChartTypeLine" onclick="toggleForecastChartType('line')">
            <i data-lucide="trending-up" style="width: 13px; height: 13px; vertical-align: middle;"></i> <span data-i18n="chart_toggle_line">Line Chart</span>
          </button>
          <button type="button" id="btnChartTypeBar" onclick="toggleForecastChartType('bar')">
            <i data-lucide="bar-chart-2" style="width: 13px; height: 13px; vertical-align: middle;"></i> <span data-i18n="chart_toggle_bar">Bar Chart</span>
          </button>
        </div>
      </div>
    </div>

    {{-- Chart.js Forecast Canvas --}}
    <div style="position: relative; height: 320px; width: 100%; margin-bottom: 16px;">
      <canvas id="multiYearProjectionChart"></canvas>
    </div>

    {{-- Auto-Insight Banner --}}
    <div class="auto-insight-banner" id="autoInsightBanner">
      <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(5, 150, 105, 0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
        <i data-lucide="lightbulb" style="width: 18px; height: 18px; color: #059669;"></i>
      </div>
      <div style="flex: 1;">
        <strong style="color: #065f46; margin-right: 6px;" data-i18n="insight_prefix">Insight:</strong>
        <span id="autoInsightText" style="color: #0f172a; font-weight: 700;">
          {{ $analytics['predictive']['plain_insight_en'] }}
        </span>
      </div>
    </div>

    {{-- Sticky Responsive Matrix Table --}}
    <div style="margin-top: 20px;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <h5 style="margin: 0; font-size: 0.92rem; font-weight: 800; color: #07095a;" data-i18n="table_proj_title">
          Detailed Grade-by-Grade Projection Matrix
        </h5>
        <small style="color: #64748b; font-size: 0.74rem;" data-i18n="table_scroll_hint">
          <i data-lucide="move-horizontal" style="width: 12px; height: 12px; vertical-align: middle;"></i> Scroll horizontally to view all columns
        </small>
      </div>

      <div class="table-responsive-sticky">
        <table class="table-sticky-pinned">
          <thead>
            <tr>
              <th style="padding: 12px 14px;" data-i18n="th_grade">Grade Level</th>
              <th style="text-align: center; padding: 12px 14px; background: #f8fafc; color: #475569;">
                <span data-i18n="th_prev_enrolled">Previous Enrolled</span><br>
                <small style="font-weight: 700; opacity: 0.85;">{{ $analytics['predictive']['school_years']['previous'] ?? 'Past S.Y.' }}</small>
              </th>
              <th style="text-align: center; padding: 12px 14px;">
                <span data-i18n="th_current_enrolled">Current Enrolled</span><br>
                <small style="font-weight: 700; opacity: 0.85;">{{ $analytics['predictive']['school_years']['current'] }}</small>
              </th>
              <th style="text-align: center; padding: 12px 14px;">
                <span data-i18n="th_year_1">Year 1 Proj</span><br>
                <small style="font-weight: 700; opacity: 0.85;">{{ $analytics['predictive']['school_years']['year_1'] }}</small>
              </th>
              <th style="text-align: center; padding: 12px 14px;">
                <span data-i18n="th_year_2">Year 2 Proj</span><br>
                <small style="font-weight: 700; opacity: 0.85;">{{ $analytics['predictive']['school_years']['year_2'] }}</small>
              </th>
              <th style="text-align: center; padding: 12px 14px;">
                <span data-i18n="th_year_3">Year 3 Proj</span><br>
                <small style="font-weight: 700; opacity: 0.85;">{{ $analytics['predictive']['school_years']['year_3'] }}</small>
              </th>
              <th style="text-align: center; padding: 12px 14px;" data-i18n="th_change">Change vs Current</th>
              <th style="text-align: center; padding: 12px 14px;" data-i18n="th_status">Capacity Status</th>
              <th style="text-align: center; padding: 12px 14px;" data-i18n="th_active_rooms">Rooms Available</th>
              <th style="text-align: center; padding: 12px 14px;" data-i18n="th_rooms_needed">Year 3 Rooms Needed</th>
              <th style="text-align: right; padding: 12px 14px;" data-i18n="th_deficit">Projected Deficit</th>
            </tr>
          </thead>
          <tbody id="predictiveTableBody">
            @foreach($analytics['predictive']['grade_analytics'] as $grade => $pStats)
              <tr>
                <td style="font-weight: 800; color: #07095a; padding: 12px 14px;">{{ $grade }}</td>
                <td style="text-align: center; font-weight: 700; color: #475569; padding: 12px 14px; background: #f8fafc;">
                  {{ $pStats['previous_enrolled'] ?? '—' }}
                </td>
                <td style="text-align: center; font-weight: 800; color: #07095a; padding: 12px 14px;">{{ $pStats['current_enrolled'] }}</td>
                <td style="text-align: center; padding: 12px 14px;">
                  <span style="font-weight: 800; color: #2563eb; font-size: 0.95rem;">{{ $pStats['projections']['year_1'] }}</span>
                  <span style="display:block;font-size:0.72rem;color:#64748b;"><span data-i18n="word_est">Est.</span> {{ $pStats['projections']['year_1_range'] }} ({{ $pStats['projections']['year_1_margin'] }})</span>
                </td>
                <td style="text-align: center; padding: 12px 14px;">
                  <span style="font-weight: 800; color: #d97706; font-size: 0.95rem;">{{ $pStats['projections']['year_2'] }}</span>
                  <span style="display:block;font-size:0.72rem;color:#64748b;"><span data-i18n="word_est">Est.</span> {{ $pStats['projections']['year_2_range'] }} ({{ $pStats['projections']['year_2_margin'] }})</span>
                </td>
                <td style="text-align: center; padding: 12px 14px;">
                  <span style="font-weight: 900; color: #7c3aed; font-size: 1rem;">{{ $pStats['projections']['year_3'] }}</span>
                  <span style="display:block;font-size:0.72rem;color:#64748b;"><span data-i18n="word_est">Est.</span> {{ $pStats['projections']['year_3_range'] }} ({{ $pStats['projections']['year_3_margin'] }})</span>
                </td>
                <td style="text-align: center; padding: 12px 14px;">
                  <span class="change-badge-pill {{ $pStats['change_vs_current'] > 0 ? 'positive' : ($pStats['change_vs_current'] < 0 ? 'negative' : 'neutral') }}">
                    {{ $pStats['change_vs_current'] > 0 ? '+' : '' }}{{ $pStats['change_vs_current'] }} {{ $pStats['change_arrow'] }}
                  </span>
                </td>
                <td style="text-align: center; padding: 12px 14px;">
                  <div class="status-tooltip-wrap">
                    <span class="room-badge" style="background: {{ $pStats['status_badge_color'] }}15; color: {{ $pStats['status_badge_color'] }}; border: 1.5px solid {{ $pStats['status_badge_color'] }}40; font-weight: 800;">
                      <span class="status-badge-text">{{ $pStats['status_badge_en'] }}</span>
                    </span>
                    <div class="status-tooltip-text">{{ $pStats['status_tooltip_en'] }}</div>
                  </div>
                </td>
                <td style="text-align: center; padding: 12px 14px; color: #64748b;">{{ $pStats['active_rooms'] }}</td>
                <td style="text-align: center; font-weight: 700; padding: 12px 14px;">{{ $pStats['rooms_needed_y3'] }}</td>
                <td style="text-align: right; padding: 12px 14px;">
                  @if($pStats['room_deficit_y3'] > 0)
                    <span class="room-badge" style="background:#fee2e2; color:#cf0707; font-weight:800;">
                      -{{ $pStats['room_deficit_y3'] }} Room(s)
                    </span>
                  @else
                    <span class="room-badge" style="background:#ecfdf5; color:#059669;" data-i18n="badge_adequate">
                      Adequate
                    </span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- 6. Prescriptive Action Center (Tier 3) --}}
  <div class="rx-card">
    <div class="rx-card-header">
      <div>
        <div style="display: flex; align-items: center; gap: 8px;">
          <span style="background: #ffde1b; color: #07095a; font-size: 0.72rem; font-weight: 900; padding: 2px 8px; border-radius: 4px;">
            RUBIX ML CLASSIFICATION TREE
          </span>
          <h4 style="margin: 0; color: #07095a; font-weight: 800;">
            Tier 3: Prescriptive Strategic Action Plans
          </h4>
        </div>
        <small style="color: #64748b;">Concrete facility, operational, and retention prescriptions categorized by enrollment scenario</small>
      </div>
    </div>

    @php
      $rxDefaultTab = ($analytics['prescriptive']['default_scenario'] ?? 'surge') === 'low' ? 'low' : 'high';
      $rxAiBrief = $analytics['prescriptive']['ai_brief'] ?? null;
    @endphp
    @if(!empty($rxAiBrief) && ($rxAiBrief['source'] ?? '') === 'gemini')
      <div style="background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border: 1px solid #bfdbfe; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <span style="background: #07095a; color: #ffde1b; font-size: 0.68rem; font-weight: 800; padding: 3px 9px; border-radius: 999px;">Gemini AI Executive Synthesis ({{ $rxAiBrief['model_used'] ?? 'Gemini' }})</span>
        </div>
        <p style="margin: 0; font-size: 0.84rem; color: #0f172a; font-weight: 600; line-height: 1.5;">{{ $rxAiBrief['executive_brief'] }}</p>
      </div>
    @endif
    {{-- Tabs for High Surge vs Low Enrollment --}}
    <div class="strategy-tabs">
      <button type="button" class="strategy-tab-btn {{ $rxDefaultTab === 'high' ? 'active' : '' }}" id="tabBtnHighSurge" onclick="switchStrategyTab('high')">
        <i data-lucide="trending-up" style="width: 15px; height: 15px;"></i>
        <span>High Enrollment Surge Prescriptions ({{ count($analytics['prescriptive']['high_surge']) }})</span>
      </button>
      <button type="button" class="strategy-tab-btn {{ $rxDefaultTab === 'low' ? 'active' : '' }}" id="tabBtnLowEnrollment" onclick="switchStrategyTab('low')">
        <i data-lucide="heart-handshake" style="width: 15px; height: 15px;"></i>
        <span>Low Enrollment &amp; Retention Prescriptions ({{ count($analytics['prescriptive']['low_enrollment']) }})</span>
      </button>
    </div>

    {{-- High Surge Tab Content --}}
    <div id="tabContentHigh" style="display: {{ $rxDefaultTab === 'high' ? 'block' : 'none' }};">
      <div class="prescription-grid" id="highSurgeCardsContainer">
        @forelse($analytics['prescriptive']['high_surge'] as $card)
          <div class="prescription-card">
            <div>
              <div class="prescription-header">
                <span class="presc-tag" style="background: {{ $card['badge_color'] }}15; color: {{ $card['badge_color'] }};">
                  {{ $card['priority_label'] ?? $card['priority'] }} &bull; {{ $card['category_label'] ?? $card['type'] }}
                </span>
                <span style="font-size: 0.78rem; font-weight: 800; color: #07095a;">{{ $card['grade'] }}</span>
              </div>
              <h5 class="prescription-title">{{ $card['title'] }}</h5>
              @if(!empty($card['evidence_badges']))
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                  @foreach($card['evidence_badges'] as $ev)
                    <span style="font-size: 0.7rem; font-weight: 700; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 2px 8px;">{{ $ev }}</span>
                  @endforeach
                </div>
              @endif
              <p class="prescription-desc">{{ $card['description'] }}</p>
              
              <strong style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 6px;">
                Recommended Action Steps:
              </strong>
              <ul class="presc-action-list">
                @foreach($card['action_items'] as $act)
                  <li>{{ $act }}</li>
                @endforeach
              </ul>
            </div>

            <div class="presc-footer">
              <span style="color: #64748b;">Estimated CapEx:</span>
              <strong style="color: {{ $card['capex_estimate'] > 0 ? '#07095a' : '#059669' }}; font-size: 0.95rem;">
                {{ $card['capex_estimate'] > 0 ? '₱' . number_format($card['capex_estimate']) : 'Operational Budget' }}
              </strong>
            </div>
          </div>
        @empty
          <div style="grid-column: 1 / -1; text-align: center; padding: 36px; background: #f8fafc; border-radius: 12px; color: #059669; font-weight: 700;">
            <i data-lucide="check-circle" style="width: 36px; height: 36px; margin-bottom: 8px;"></i>
            <p style="margin: 0;">No immediate room deficits detected under current parameters. Campus capacity is adequate.</p>
          </div>
        @endforelse
      </div>
    </div>

    {{-- Low Enrollment Tab Content --}}
    <div id="tabContentLow" style="display: {{ $rxDefaultTab === 'low' ? 'block' : 'none' }};">
      <div class="prescription-grid" id="lowEnrollmentCardsContainer">
        @forelse($analytics['prescriptive']['low_enrollment'] as $card)
          <div class="prescription-card">
            <div>
              <div class="prescription-header">
                <span class="presc-tag" style="background: {{ $card['badge_color'] }}15; color: {{ $card['badge_color'] }};">
                  {{ $card['priority_label'] ?? $card['priority'] }} &bull; {{ $card['category_label'] ?? $card['type'] }}
                </span>
                <span style="font-size: 0.78rem; font-weight: 800; color: #07095a;">{{ $card['grade'] }}</span>
              </div>
              <h5 class="prescription-title">{{ $card['title'] }}</h5>
              @if(!empty($card['evidence_badges']))
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                  @foreach($card['evidence_badges'] as $ev)
                    <span style="font-size: 0.7rem; font-weight: 700; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 2px 8px;">{{ $ev }}</span>
                  @endforeach
                </div>
              @endif
              <p class="prescription-desc">{{ $card['description'] }}</p>
              
              <strong style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 6px;">
                Strategic Interventions:
              </strong>
              <ul class="presc-action-list">
                @foreach($card['action_items'] as $act)
                  <li>{{ $act }}</li>
                @endforeach
              </ul>
            </div>

            <div class="presc-footer">
              <span style="color: #64748b;">Anticipated Impact:</span>
              <strong style="color: #059669; font-size: 0.85rem;">{{ $card['expected_impact'] ?? 'Retention Growth' }}</strong>
            </div>
          </div>
        @empty
          <div style="grid-column: 1 / -1; text-align: center; padding: 36px; background: #f8fafc; border-radius: 12px; color: #64748b;">
            No severe under-enrollment or retention flags detected.
          </div>
        @endforelse
      </div>
    </div>
  </div>

</div>

{{-- Add Classroom Modal --}}
<div id="addRoomModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(7,9,90,0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
  <div style="background:white; border-radius:16px; padding:24px; width:100%; max-width:480px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h4 style="margin:0; font-weight:800; color:#07095a;">Register Campus Classroom</h4>
      <button type="button" onclick="document.getElementById('addRoomModal').style.display='none'" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.analytics.room-expansion.rooms.store') }}">
      @csrf
      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Room Number / Name *</label>
        <input type="text" name="room_number" class="form-control" placeholder="e.g. Room 205, STEM Lab" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
      </div>

      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Building / Wing *</label>
        <input type="text" name="building" list="existingBuildingsList" class="form-control" placeholder="e.g. Main Academic Wing" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        <datalist id="existingBuildingsList">
          @foreach($analytics['descriptive']['classrooms_inventory']->pluck('building')->unique()->filter() as $bldg)
            <option value="{{ $bldg }}">{{ $bldg }}</option>
          @endforeach
        </datalist>
      </div>

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom: 12px;">
        <div>
          <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Assigned Grade</label>
          <select name="grade_level" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:8px;">
            <option value="">-- Flexible / Multi-purpose --</option>
            <option value="Kinder">Kinder</option>
            <option value="Grade 1">Grade 1</option>
            <option value="Grade 2">Grade 2</option>
            <option value="Grade 3">Grade 3</option>
            <option value="Grade 4">Grade 4</option>
            <option value="Grade 5">Grade 5</option>
            <option value="Grade 6">Grade 6</option>
          </select>
        </div>
        <div>
          <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Max Capacity *</label>
          <input type="number" name="capacity" value="30" min="10" max="80" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        </div>
      </div>

      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Facility Status</label>
        <select name="status" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:8px;">
          <option value="active">Active Classroom</option>
          <option value="maintenance">Under Renovation / Maintenance</option>
          <option value="planned_expansion">Planned Expansion</option>
        </select>
      </div>

      <div style="margin-bottom: 16px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Facility Notes (Optional)</label>
        <textarea name="notes" rows="2" style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;" placeholder="Special equipment, air-conditioning, etc."></textarea>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('addRoomModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm" style="background:#07095a; color:#ffde1b; font-weight:800;">Save Classroom</button>
      </div>
    </form>
  </div>
</div>

{{-- Edit Classroom Modal --}}
<div id="editRoomModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(7,9,90,0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
  <div style="background:white; border-radius:16px; padding:24px; width:100%; max-width:480px; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h4 style="margin:0; font-weight:800; color:#07095a;">Update Campus Classroom</h4>
      <button type="button" onclick="closeEditRoomModal()" style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
    </div>

    <form id="editRoomForm" method="POST" action="">
      @csrf
      @method('PUT')
      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Room Number / Name *</label>
        <input type="text" id="editRoomNumber" name="room_number" class="form-control" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
      </div>

      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Building / Wing *</label>
        <input type="text" id="editRoomBuilding" name="building" list="existingBuildingsList" class="form-control" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
      </div>

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom: 12px;">
        <div>
          <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Assigned Grade</label>
          <select id="editRoomGrade" name="grade_level" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:8px;">
            <option value="">-- Flexible / Multi-purpose --</option>
            <option value="Kinder">Kinder</option>
            <option value="Grade 1">Grade 1</option>
            <option value="Grade 2">Grade 2</option>
            <option value="Grade 3">Grade 3</option>
            <option value="Grade 4">Grade 4</option>
            <option value="Grade 5">Grade 5</option>
            <option value="Grade 6">Grade 6</option>
          </select>
        </div>
        <div>
          <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Max Capacity *</label>
          <input type="number" id="editRoomCapacity" name="capacity" min="10" max="80" required style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        </div>
      </div>

      <div style="margin-bottom: 12px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Facility Status</label>
        <select id="editRoomStatus" name="status" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:8px;">
          <option value="active">Active Classroom</option>
          <option value="maintenance">Under Renovation / Maintenance</option>
          <option value="planned_expansion">Planned Expansion</option>
        </select>
      </div>

      <div style="margin-bottom: 16px;">
        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:4px;">Facility Notes (Optional)</label>
        <textarea id="editRoomNotes" name="notes" rows="2" style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;" placeholder="Special equipment, air-conditioning, etc."></textarea>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeEditRoomModal()">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm" style="background:#07095a; color:#ffde1b; font-weight:800;">Update Classroom</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let forecastChart = null;
let currentChartType = 'line';
let currentLanguage = localStorage.getItem('cca_analytics_lang') || 'en';
let cachedAnalytics = @json($analytics);
let schoolYearLabels = @json($analytics['predictive']['school_years']);
const DEFAULT_CAPACITY = {{ (int) $capacity }};

// Complete English/Tagalog translation dictionary
const ccaLangData = {
    en: {
        btn_add_room: "Add Classroom",
        btn_print_proposal: "Print Proposal",
        card_current_title: "Total Current Students",
        card_current_sub: "Enrolled across 7 grade levels (Kinder–G6)",
        card_projected_title: "Total Projected (Year 3)",
        card_projected_sub: "Projected Horizon for " + (schoolYearLabels.year_3 || 'Year 3'),
        card_near_over_title: "Near / Over Capacity",
        label_grades_word: "Grades",
        safe_capacity_text: "All grades within safe limit (<80%)",
        card_rooms_needed_title: "Additional Rooms Needed",
        card_rooms_needed_sub: "Ceiling: 25 Pupils/Room standard",
        how_title: "How Projections Are Computed",
        how_subtitle: "Demographic Cohort Progression Survival Model • Standard Capacity: 25 Pupils/Room",
        how_click_toggle: "Click to Expand / Collapse",
        how_intro: "Christ Centered Academy utilizes an actuarial Demographic Cohort Progression Survival Model. Rather than guessing grade populations independently, each student cohort is strictly tracked as they graduate from one grade into the next year-by-year, adjusted for empirical retention and net transferees.",
        formula_kinder_label: "1. Kindergarten New-Intake Formula",
        formula_kinder_desc: "Kindergarten has no prior grade feeder. Its population is estimated from historical incoming enrollment (avg. 16 pupils) multiplied by the annual scenario growth rate.",
        formula_grade_label: "2. Grades 1 to 6 Progression Formula",
        formula_grade_desc: "Each advancing cohort passes into the next grade level with an empirical retention rate (96.2%), plus net historical lateral transferees (transfers in minus transfers out).",
        formula_example_label: "3. Plain-Language Worked Example (Grade 2)",
        formula_example_desc: "If Grade 1 currently has 20 students, roughly 19 students will successfully advance to Grade 2 next school year. Cohorts are conserved and do not drop abruptly to 12.",
        meta_retention_label: "Empirical Retention Rate:",
        meta_history_label: "Historical Census Depth:",
        meta_capacity_label: "Classroom Capacity Benchmark:",
        tier2_title: "Tier 2: Predictive 3-Year Enrollment & Room Demand",
        tier2_subtitle: "Cohort progression survival model projected forward across 3 academic cycles",
        legend_capacity_line: "• Ceiling: 25 Seats",
        chart_toggle_line: "Line Chart",
        chart_toggle_bar: "Bar Chart",
        chart_y_axis_title: "Student Count",
        chart_capacity_label: "Room Capacity Ceiling (25)",
        insight_prefix: "Insight:",
        table_proj_title: "Detailed Grade-by-Grade Projection Matrix",
        table_scroll_hint: "Scroll horizontally to view all columns",
        th_grade: "Grade Level",
        th_prev_enrolled: "Previous Enrolled",
        th_current_enrolled: "Current Enrolled",
        th_year_1: "Year 1 Proj",
        th_year_2: "Year 2 Proj",
        th_year_3: "Year 3 Proj",
        th_change: "Change vs Current",
        th_status: "Capacity Status",
        th_active_rooms: "Rooms Available",
        th_rooms_needed: "Year 3 Rooms Needed",
        th_deficit: "Projected Deficit",
        word_est: "Est.",
        badge_adequate: "Adequate",
        status_ok: "OK",
        status_near: "Near Capacity",
        status_over: "Over Capacity",
    },
    tl: {
        btn_add_room: "Magdagdag ng Silid",
        btn_print_proposal: "I-print ang Panukala",
        card_current_title: "Kasalukuyang Kabuuang Mag-aaral",
        card_current_sub: "Naka-enroll sa 7 baitang (Kinder–G6)",
        card_projected_title: "Tinatayang Kabuuan (Ika-3 Taon)",
        card_projected_sub: "Proyeksiyong abot hanggang " + (schoolYearLabels.year_3 || 'Ika-3 Taon'),
        card_near_over_title: "Malapit / Lagpas sa Kapasidad",
        label_grades_word: "Baitang",
        safe_capacity_text: "Lahat ng baitang ay ligtas (<80%)",
        card_rooms_needed_title: "Karagdagang Silid na Kailangan",
        card_rooms_needed_sub: "Limitasyon: Karaniwang 25 Mag-aaral/Silid",
        how_title: "Paano Kinakalkula ang mga Projections",
        how_subtitle: "Demographic Cohort Progression Survival Model • Karaniwang Kapasidad: 25 Mag-aaral/Silid",
        how_click_toggle: "Pindutin upang Buksan / Isara",
        how_intro: "Gumagamit ang Christ Centered Academy ng actuarial Demographic Cohort Progression Survival Model. Sa halip na manghula nang hiwalay sa bawat baitang, sinusubaybayan ang bawat pangkat ng mag-aaral habang sila ay sumusulong sa susunod na baitang taon-taon, gamit ang aktwal na retention rate at net transferees.",
        formula_kinder_label: "1. Formula para sa Bagong Pasok sa Kindergarten",
        formula_kinder_desc: "Walang naunang baitang ang Kindergarten. Ang bilang nito ay tinataya mula sa datos ng nakaraang pagpapatala (karaniwang 16 mag-aaral) na pinarami sa simulated growth rate.",
        formula_grade_label: "2. Formula sa Pagsulong mula Grade 1 hanggang Grade 6",
        formula_grade_desc: "Ang bawat sumusulong na pangkat ay pumapasok sa susunod na baitang gamit ang empirical retention rate (96.2%), kasama ang net lateral transferees (transfers in bawas transfers out).",
        formula_example_label: "3. Simpleng Halimbawa (Grade 2)",
        formula_example_desc: "Kung may 20 mag-aaral sa Grade 1 ngayon, humigit-kumulang 19 mag-aaral ang aabante sa Grade 2 sa susunod na taon. Nananatili ang cohort at hindi biglang babagsak sa 12.",
        meta_retention_label: "Empirical Retention Rate:",
        meta_history_label: "Taon ng Kasaysayan ng Datos:",
        meta_capacity_label: "Kapasidad ng Silid-Aralan:",
        tier2_title: "Tier 2: Proyeksiyong 3-Taong Enrollment at Pangangailangan sa Silid",
        tier2_subtitle: "Cohort survival model na pinalawig para sa 3 siklo ng taong panuruan",
        legend_capacity_line: "• Limitasyon: 25 Upuan",
        chart_toggle_line: "Line Chart",
        chart_toggle_bar: "Bar Chart",
        chart_y_axis_title: "Bilang ng Mag-aaral",
        chart_capacity_label: "Limitasyon ng Silid (25)",
        insight_prefix: "Pagsusuri:",
        table_proj_title: "Detalyadong Matrix ng Proyeksiyon Bawat Baitang",
        table_scroll_hint: "I-scroll pakanan upang makita ang lahat ng kolum",
        th_grade: "Baitang",
        th_prev_enrolled: "Nakaraang Naka-enroll",
        th_current_enrolled: "Kasalukuyang Naka-enroll",
        th_year_1: "Taon 1 Proj",
        th_year_2: "Taon 2 Proj",
        th_year_3: "Taon 3 Proj",
        th_change: "Pagbabago vs Kasalukuyan",
        th_status: "Katayuan ng Kapasidad",
        th_active_rooms: "Silid na Mayroon",
        th_rooms_needed: "Kailangang Silid (Y3)",
        th_deficit: "Kakulangan sa Silid",
        word_est: "Tin.",
        badge_adequate: "Sapat",
        status_ok: "Ayos Lang",
        status_near: "Halos Puno",
        status_over: "Lagpas sa Kapasidad",
    }
};

function switchLanguage(lang) {
    currentLanguage = lang;
    localStorage.setItem('cca_analytics_lang', lang);

    const btnEn = document.getElementById('langBtnEn');
    const btnTl = document.getElementById('langBtnTl');
    if (btnEn && btnTl) {
        if (lang === 'tl') {
            btnEn.classList.remove('active');
            btnTl.classList.add('active');
        } else {
            btnTl.classList.remove('active');
            btnEn.classList.add('active');
        }
    }

    const dict = ccaLangData[lang] || ccaLangData.en;
    document.querySelectorAll('[data-i18n]').forEach(elem => {
        const key = elem.getAttribute('data-i18n');
        if (dict[key]) {
            elem.textContent = dict[key];
        }
    });

    const insightElem = document.getElementById('autoInsightText');
    if (insightElem && cachedAnalytics && cachedAnalytics.predictive) {
        insightElem.textContent = lang === 'tl'
            ? (cachedAnalytics.predictive.plain_insight_tl || cachedAnalytics.predictive.plain_insight_en)
            : cachedAnalytics.predictive.plain_insight_en;
    }

    document.querySelectorAll('.status-tooltip-wrap').forEach(wrap => {
        const badgeText = wrap.querySelector('.status-badge-text');
        const tooltipBox = wrap.querySelector('.status-tooltip-text');
        if (badgeText && tooltipBox) {
            const currentBadge = badgeText.textContent.trim();
            if (currentBadge === 'OK' || currentBadge === 'Ayos Lang') {
                badgeText.textContent = dict.status_ok;
                tooltipBox.textContent = lang === 'tl'
                    ? "Pasok sa kumportableng kapasidad (<80% o mababa sa 20 mag-aaral para sa 25-upuang silid)."
                    : "Within comfortable room capacity (<80% or under 20 students for a 25-seat room).";
            } else if (currentBadge === 'Near Capacity' || currentBadge === 'Halos Puno') {
                badgeText.textContent = dict.status_near;
                tooltipBox.textContent = lang === 'tl'
                    ? "Malapit na sa limitasyon ng silid (≥80% o 20–25 mag-aaral). Subaybayan nang mabuti."
                    : "Approaching room limit (≥80% or 20–25 students). Monitor enrollment closely.";
            } else if (currentBadge === 'Over Capacity' || currentBadge === 'Lagpas sa Kapasidad') {
                badgeText.textContent = dict.status_over;
                tooltipBox.textContent = lang === 'tl'
                    ? "Lagpas sa karaniwang 25-mag-aaral na limitasyon. Kailangan ng dagdag na silid o paghati ng seksyon."
                    : "Exceeds standard 25-pupil room limit. Classroom expansion or section split needed.";
            }
        }
    });

    if (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.grade_analytics) {
        initForecastChart(cachedAnalytics.predictive.grade_analytics, currentChartType);
    }
}

function toggleForecastChartType(type) {
    currentChartType = type;
    const btnLine = document.getElementById('btnChartTypeLine');
    const btnBar = document.getElementById('btnChartTypeBar');
    if (type === 'bar') {
        btnBar.classList.add('active');
        btnLine.classList.remove('active');
    } else {
        btnLine.classList.add('active');
        btnBar.classList.remove('active');
    }

    if (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.grade_analytics) {
        initForecastChart(cachedAnalytics.predictive.grade_analytics, currentChartType);
    }
}

function initForecastChart(gradeAnalytics, type = 'line', capacityCeiling = null) {
    const grades = Object.keys(gradeAnalytics);
    const canvas = document.getElementById('multiYearProjectionChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (forecastChart) forecastChart.destroy();

    const capCeil = capacityCeiling || DEFAULT_CAPACITY;
    const ceilLabel = currentLanguage === 'tl' ? `Limitasyon ng Silid (${capCeil})` : `Room Capacity Ceiling (${capCeil})`;

    const sy = schoolYearLabels || {
        previous: 'Past S.Y.',
        current: 'Current S.Y.',
        year_1: 'Year 1 Proj',
        year_2: 'Year 2 Proj',
        year_3: 'Year 3 Proj',
    };

    const rxActiveHistory = window.rxActiveHistory || '1';
    const histYears = (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.historical_years) || [];
    const histSeries = (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.historical_series) || {};

    let selectedHistYears = [];
    if (rxActiveHistory === '0') {
        selectedHistYears = [];
    } else if (rxActiveHistory === '1') {
        selectedHistYears = histYears.slice(-1);
    } else if (rxActiveHistory === '2') {
        selectedHistYears = histYears.slice(-2);
    } else if (rxActiveHistory === '3') {
        selectedHistYears = histYears.slice(-3);
    } else {
        selectedHistYears = histYears.slice();
    }

    const timeLabels = [
        ...selectedHistYears.map(y => 'S.Y. ' + y.replace('-', '–')),
        sy.current,
        sy.year_1,
        sy.year_2,
        sy.year_3
    ];
    const ceilData = Array(timeLabels.length).fill(capCeil);

    const gradeColors = {
        'Kinder': '#0284c7',
        'Grade 1': '#10b981',
        'Grade 2': '#f59e0b',
        'Grade 3': '#8b5cf6',
        'Grade 4': '#ec4899',
        'Grade 5': '#06b6d4',
        'Grade 6': '#07095a',
    };

    let datasets = [];

    if (type === 'line') {
        grades.forEach(g => {
            const ga = gradeAnalytics[g];
            const histPts = selectedHistYears.map(hy => (histSeries[hy] && histSeries[hy][g] !== undefined) ? histSeries[hy][g] : 0);
            const dataPts = [
                ...histPts,
                ga.current_enrolled,
                ga.projections.year_1,
                ga.projections.year_2,
                ga.projections.year_3
            ];
            const color = gradeColors[g] || '#475569';

            datasets.push({
                label: g,
                data: dataPts,
                borderColor: color,
                backgroundColor: color,
                borderWidth: 2.6,
                tension: 0.3,
                pointRadius: 4.5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: color,
                pointBorderWidth: 2.2,
                fill: false,
                order: 2,
            });
        });

        datasets.push({
            label: ceilLabel,
            data: ceilData,
            borderColor: '#ef4444',
            backgroundColor: 'rgba(239, 68, 68, 0.08)',
            borderWidth: 2.2,
            borderDash: [6, 6],
            pointRadius: 0,
            fill: false,
            order: 0,
        });

        forecastChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: timeLabels,
                datasets: datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: Math.max(30, capCeil + 5),
                        title: {
                            display: true,
                            text: currentLanguage === 'tl' ? 'Bilang ng Mag-aaral' : 'Student Count',
                            font: { weight: 'bold', size: 12 }
                        },
                        grid: { color: 'rgba(226, 232, 240, 0.7)' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { weight: 'bold', size: 11 } }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            boxWidth: 14,
                            font: { weight: 'bold', size: 11 },
                            padding: 12
                        }
                    },
                    tooltip: {
                        padding: 10,
                        boxPadding: 4,
                        bodyFont: { size: 12 },
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + ' pupils';
                            }
                        }
                    }
                }
            }
        });
    } else {
        grades.forEach(g => {
            const ga = gradeAnalytics[g];
            const histPts = selectedHistYears.map(hy => (histSeries[hy] && histSeries[hy][g] !== undefined) ? histSeries[hy][g] : 0);
            const dataPts = [
                ...histPts,
                ga.current_enrolled,
                ga.projections.year_1,
                ga.projections.year_2,
                ga.projections.year_3
            ];
            const color = gradeColors[g] || '#475569';

            datasets.push({
                label: g,
                data: dataPts,
                backgroundColor: color,
                borderRadius: 4,
                order: 2,
            });
        });

        datasets.push({
            type: 'line',
            label: ceilLabel,
            data: ceilData,
            borderColor: '#ef4444',
            backgroundColor: 'transparent',
            borderWidth: 2.2,
            borderDash: [6, 6],
            pointRadius: 0,
            order: 0,
        });

        forecastChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: timeLabels,
                datasets: datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: Math.max(30, capCeil + 5),
                        title: {
                            display: true,
                            text: currentLanguage === 'tl' ? 'Bilang ng Mag-aaral' : 'Student Count',
                            font: { weight: 'bold', size: 12 }
                        },
                        grid: { color: 'rgba(226, 232, 240, 0.7)' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { weight: 'bold', size: 11 } }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            boxWidth: 14,
                            font: { weight: 'bold', size: 11 },
                            padding: 12
                        }
                    }
                }
            }
        });
    }
}

function openEditRoomModal(target) {
    let room = target;
    if (target && target.getAttribute && target.getAttribute('data-room')) {
        try {
            room = JSON.parse(target.getAttribute('data-room'));
        } catch(e) {
            console.error('Failed to parse room data', e);
        }
    } else if (typeof target === 'string') {
        try {
            room = JSON.parse(target);
        } catch(e) {}
    }

    document.getElementById('editRoomForm').action = "/admin/analytics/room-expansion/rooms/" + room.id;
    document.getElementById('editRoomNumber').value = room.room_number || '';
    document.getElementById('editRoomBuilding').value = room.building || '';
    document.getElementById('editRoomGrade').value = room.grade_level || '';
    document.getElementById('editRoomCapacity').value = room.capacity || 25;
    document.getElementById('editRoomStatus').value = room.status || 'active';
    document.getElementById('editRoomNotes').value = room.notes || '';
    document.getElementById('editRoomModal').style.display = 'flex';
    if (window.lucide) { lucide.createIcons(); }
}

function closeEditRoomModal() {
    document.getElementById('editRoomModal').style.display = 'none';
}

function showNotification(message, type = 'success') {
    const container = document.getElementById('liveAlertContainer');
    if (!container) return;

    const isSuccess = type === 'success';
    const alertDiv = document.createElement('div');
    alertDiv.style.cssText = `background: ${isSuccess ? '#ecfdf5' : '#fee2e2'}; border: 1px solid ${isSuccess ? '#a7f3d0' : '#fecaca'}; color: ${isSuccess ? '#065f46' : '#991b1b'}; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; font-weight: 600; font-size: 0.88rem; animation: fadeIn 0.3s ease;`;
    alertDiv.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px;">
            <i data-lucide="${isSuccess ? 'check-circle' : 'alert-triangle'}" style="width: 18px; height: 18px; color: ${isSuccess ? '#059669' : '#cf0707'};"></i>
            <span>${message}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:${isSuccess ? '#065f46' : '#991b1b'}; cursor:pointer; font-size:1.2rem;">&times;</button>
    `;
    container.prepend(alertDiv);
    if (window.lucide) { lucide.createIcons(); }

    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.remove();
        }
    }, 6000);
}

document.addEventListener('DOMContentLoaded', () => {
    const addModal = document.getElementById('addRoomModal');
    const editModal = document.getElementById('editRoomModal');

    window.addEventListener('click', (e) => {
        if (e.target === addModal) addModal.style.display = 'none';
        if (e.target === editModal) editModal.style.display = 'none';
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (addModal) addModal.style.display = 'none';
            if (editModal) editModal.style.display = 'none';
        }
    });

    const rxHistSwitch = document.getElementById('rxHistorySwitch');
    if (rxHistSwitch) {
        rxHistSwitch.addEventListener('click', function(e) {
            const b = e.target.closest('button');
            if (!b) return;
            rxHistSwitch.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
            window.rxActiveHistory = b.dataset.h;
            if (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.grade_analytics) {
                initForecastChart(cachedAnalytics.predictive.grade_analytics, currentChartType);
            }
        });
    }

    if (cachedAnalytics && cachedAnalytics.predictive && cachedAnalytics.predictive.grade_analytics) {
        initForecastChart(cachedAnalytics.predictive.grade_analytics, currentChartType);
    }

    if (currentLanguage === 'tl') {
        switchLanguage('tl');
    }

    const editRoomForm = document.getElementById('editRoomForm');
    if (editRoomForm) {
        editRoomForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const action = this.action;
            const formData = new FormData(this);

            fetch(action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.room) {
                    closeEditRoomModal();
                    showNotification(data.message || 'Classroom updated successfully.', 'success');

                    const r = data.room;
                    const card = document.getElementById('room-card-' + r.id);
                    if (card) {
                        const titleElem = document.getElementById('room-title-' + r.id);
                        if (titleElem) titleElem.textContent = r.room_number;
                        const bldgElem = document.getElementById('room-bldg-' + r.id);
                        if (bldgElem) bldgElem.textContent = r.building;
                        const gradeElem = document.getElementById('room-grade-' + r.id);
                        if (gradeElem) gradeElem.textContent = 'Grade: ' + (r.grade_level || 'Multi-purpose');
                        const capElem = document.getElementById('room-cap-' + r.id);
                        if (capElem) capElem.textContent = 'Cap: ' + r.capacity + ' seats';

                        const notesElem = document.getElementById('room-notes-' + r.id);
                        if (notesElem) {
                            if (r.notes) {
                                notesElem.textContent = r.notes.length > 60 ? r.notes.substring(0, 60) + '...' : r.notes;
                                notesElem.style.display = 'block';
                            } else {
                                notesElem.style.display = 'none';
                            }
                        }

                        const badgeElem = document.getElementById('room-badge-' + r.id);
                        if (badgeElem) {
                            const statusLabel = r.status.replace('_', ' ');
                            badgeElem.textContent = statusLabel.charAt(0).toUpperCase() + statusLabel.slice(1);
                            if (r.status === 'active') {
                                badgeElem.style.background = '#ecfdf5';
                                badgeElem.style.color = '#059669';
                            } else if (r.status === 'maintenance') {
                                badgeElem.style.background = '#fef3c7';
                                badgeElem.style.color = '#b45309';
                            } else {
                                badgeElem.style.background = '#fee2e2';
                                badgeElem.style.color = '#cf0707';
                            }
                        }

                        const editBtn = card.querySelector('.btn-edit-room');
                        if (editBtn) {
                            editBtn.setAttribute('data-room', JSON.stringify(r));
                        }
                    }

                    if (data.analytics) {
                        updateDashboardDOM(data.analytics, false);
                    }
                } else {
                    alert((data && data.message) ? data.message : 'Failed to update classroom.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('A network error occurred while updating the classroom.');
            });
        });
    }

    if (window.lucide) {
        lucide.createIcons();
    }
});

function updateDashboardDOM(a, smoothChart = false) {
    cachedAnalytics = a;

    // 1. Top Summary Cards
    const summaryCur = document.getElementById('summaryTotalCurrent');
    if (summaryCur && a.descriptive) summaryCur.textContent = a.descriptive.total_active_students;

    const summaryY3 = document.getElementById('summaryTotalProjectedY3');
    if (summaryY3 && a.predictive) summaryY3.textContent = a.predictive.projected_year_3;

    const summaryPill = document.getElementById('summaryY3ChangePill');
    if (summaryPill && a.predictive && a.predictive.summary_cards) {
        const sc = a.predictive.summary_cards;
        const sign = sc.change_y3 >= 0 ? '+' : '';
        summaryPill.className = 'change-badge-pill ' + (sc.change_y3 >= 0 ? 'positive' : 'negative');
        summaryPill.textContent = `${sign}${sc.change_y3} (${sign}${sc.change_y3_pct}%) ${sc.change_y3_arrow}`;
    }

    const nearOverCount = document.getElementById('summaryNearOverCount');
    if (nearOverCount && a.predictive && a.predictive.summary_cards) {
        nearOverCount.textContent = a.predictive.summary_cards.grades_near_or_over_count;
        nearOverCount.parentElement.style.color = a.predictive.summary_cards.grades_near_or_over_count > 0 ? '#d97706' : '#059669';
    }

    const nearOverList = document.getElementById('summaryNearOverList');
    if (nearOverList && a.predictive && a.predictive.summary_cards) {
        const list = a.predictive.summary_cards.grades_near_or_over_list || [];
        nearOverList.textContent = list.length > 0
            ? list.join(', ')
            : (currentLanguage === 'tl' ? 'Lahat ng baitang ay ligtas (<80%)' : 'All grades within safe limit (<80%)');
    }

    const roomsNeededVal = document.getElementById('summaryRoomsNeededVal');
    if (roomsNeededVal && a.predictive) {
        if (a.predictive.peak_room_deficit > 0) {
            roomsNeededVal.textContent = '+' + a.predictive.peak_room_deficit + ' Rooms';
            roomsNeededVal.style.color = '#cf0707';
        } else {
            roomsNeededVal.textContent = currentLanguage === 'tl' ? '0 Silid na Kailangan' : '0 Rooms Needed';
            roomsNeededVal.style.color = '#059669';
        }
    }

    // 2. Update Auto-Insight Banner
    const insightText = document.getElementById('autoInsightText');
    if (insightText && a.predictive) {
        insightText.textContent = currentLanguage === 'tl'
            ? (a.predictive.plain_insight_tl || a.predictive.plain_insight_en)
            : a.predictive.plain_insight_en;
    }

    // 3. Update Descriptive KPI Cards
    const kpiRoomsElem = document.getElementById('kpiTotalRooms');
    if (kpiRoomsElem && a.descriptive) kpiRoomsElem.textContent = a.descriptive.total_physical_rooms;

    const kpiSeatsElem = document.getElementById('kpiTotalSeats');
    if (kpiSeatsElem && a.descriptive) kpiSeatsElem.textContent = a.descriptive.total_seating_capacity + ' total seats';

    const kpiStudentsElem = document.getElementById('kpiActiveStudents');
    if (kpiStudentsElem && a.descriptive) kpiStudentsElem.textContent = a.descriptive.total_active_students;

    const kpiUtilElem = document.getElementById('kpiOverallUtil');
    if (kpiUtilElem && a.descriptive) kpiUtilElem.textContent = a.descriptive.overall_utilization + '%';
    
    const peakDeficitElem = document.getElementById('kpiPeakDeficit');
    if (peakDeficitElem && a.predictive) {
        if (a.predictive.peak_room_deficit > 0) {
            peakDeficitElem.textContent = '+' + a.predictive.peak_room_deficit + ' Rooms';
            peakDeficitElem.style.color = '#cf0707';
        } else {
            peakDeficitElem.textContent = '0 Deficit';
            peakDeficitElem.style.color = '#059669';
        }
    }

    const y3ProjElem = document.getElementById('kpiYear3Projected');
    if (y3ProjElem && a.predictive) y3ProjElem.textContent = a.predictive.projected_year_3 + ' pupils';

    const grandCapexElem = document.getElementById('kpiGrandCapex');
    if (grandCapexElem && a.prescriptive && a.prescriptive.financial_capex) {
        grandCapexElem.textContent = Number(a.prescriptive.financial_capex.grand_total_capex).toLocaleString();
    }

    const teacherOpexElem = document.getElementById('kpiTeacherOpex');
    if (teacherOpexElem && a.prescriptive && a.prescriptive.financial_capex) {
        teacherOpexElem.textContent = `+ ₱${Number(a.prescriptive.financial_capex.teacher_annual_opex).toLocaleString()}/yr Staff OpEx`;
    }

    const sentimentScoreElem = document.getElementById('kpiSentimentScore');
    if (sentimentScoreElem && a.descriptive && a.descriptive.sentiment_snapshot) {
        sentimentScoreElem.textContent = a.descriptive.sentiment_snapshot.satisfaction_index !== null
            ? a.descriptive.sentiment_snapshot.satisfaction_index + '%'
            : 'N/A';
    }

    // 4. Update Sticky Predictive Matrix Table Body
    const tbody = document.getElementById('predictiveTableBody');
    if (tbody && a.predictive && a.predictive.grade_analytics) {
        const ga = a.predictive.grade_analytics;
        const grades = Object.keys(ga);
        const dict = ccaLangData[currentLanguage] || ccaLangData.en;

        tbody.innerHTML = grades.map(g => {
            const p = ga[g];
            const changeSign = p.change_vs_current > 0 ? '+' : '';
            const changeClass = p.change_vs_current > 0 ? 'positive' : (p.change_vs_current < 0 ? 'negative' : 'neutral');
            const prevText = p.previous_enrolled != null ? p.previous_enrolled : '—';

            let deficitBadge = '';
            if (p.room_deficit_y3 > 0) {
                deficitBadge = `<span class="room-badge" style="background:#fee2e2; color:#cf0707; font-weight:800;">-${p.room_deficit_y3} Room(s)</span>`;
            } else {
                deficitBadge = `<span class="room-badge" style="background:#ecfdf5; color:#059669;">${dict.badge_adequate}</span>`;
            }

            return `
                <tr>
                    <td style="font-weight: 800; color: #07095a; padding: 12px 14px;">${g}</td>
                    <td style="text-align: center; font-weight: 700; color: #475569; padding: 12px 14px; background: #f8fafc;">
                        ${prevText}
                    </td>
                    <td style="text-align: center; font-weight: 800; color: #07095a; padding: 12px 14px;">${p.current_enrolled}</td>
                    <td style="text-align: center; padding: 12px 14px;">
                        <span style="font-weight: 800; color: #2563eb; font-size: 0.95rem;">${p.projections.year_1}</span>
                        <span style="display:block;font-size:0.72rem;color:#64748b;">${dict.word_est} ${p.projections.year_1_range} (${p.projections.year_1_margin})</span>
                    </td>
                    <td style="text-align: center; padding: 12px 14px;">
                        <span style="font-weight: 800; color: #d97706; font-size: 0.95rem;">${p.projections.year_2}</span>
                        <span style="display:block;font-size:0.72rem;color:#64748b;">${dict.word_est} ${p.projections.year_2_range} (${p.projections.year_2_margin})</span>
                    </td>
                    <td style="text-align: center; padding: 12px 14px;">
                        <span style="font-weight: 900; color: #7c3aed; font-size: 1rem;">${p.projections.year_3}</span>
                        <span style="display:block;font-size:0.72rem;color:#64748b;">${dict.word_est} ${p.projections.year_3_range} (${p.projections.year_3_margin})</span>
                    </td>
                    <td style="text-align: center; padding: 12px 14px;">
                        <span class="change-badge-pill ${changeClass}">
                            ${changeSign}${p.change_vs_current} ${p.change_arrow}
                        </span>
                    </td>
                    <td style="text-align: center; padding: 12px 14px;">
                        <div class="status-tooltip-wrap">
                            <span class="room-badge" style="background: ${p.status_badge_color}15; color: ${p.status_badge_color}; border: 1.5px solid ${p.status_badge_color}40; font-weight: 800;">
                                <span class="status-badge-text">${currentLanguage === 'tl' ? p.status_badge_tl : p.status_badge_en}</span>
                            </span>
                            <div class="status-tooltip-text">${currentLanguage === 'tl' ? p.status_tooltip_tl : p.status_tooltip_en}</div>
                        </div>
                    </td>
                    <td style="text-align: center; padding: 12px 14px; color: #64748b;">${p.active_rooms}</td>
                    <td style="text-align: center; font-weight: 700; padding: 12px 14px;">${p.rooms_needed_y3}</td>
                    <td style="text-align: right; padding: 12px 14px;">
                        ${deficitBadge}
                    </td>
                </tr>
            `;
        }).join('');
    }

    // 5. Update Forecast Chart
    if (a.predictive && a.predictive.grade_analytics) {
        const cap = a.predictive.benchmark_capacity || DEFAULT_CAPACITY;
        initForecastChart(a.predictive.grade_analytics, currentChartType, cap);
    }

    // 6. Update Prescriptive High Surge Cards
    const highContainer = document.getElementById('highSurgeCardsContainer');
    if (highContainer && a.prescriptive) {
        const surgeList = a.prescriptive.high_surge || [];
        if (surgeList.length > 0) {
            highContainer.innerHTML = surgeList.map(card => `
                <div class="prescription-card">
                    <div>
                        <div class="prescription-header">
                            <span class="presc-tag" style="background: ${card.badge_color}15; color: ${card.badge_color};">
                                ${card.priority_label || card.priority} &bull; ${card.category_label || card.type}
                            </span>
                            <span style="font-size: 0.78rem; font-weight: 800; color: #07095a;">${card.grade}</span>
                        </div>
                        <h5 class="prescription-title">${card.title}</h5>
                        ${(card.evidence_badges && card.evidence_badges.length) ? `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">${card.evidence_badges.map(ev => `<span style="font-size:0.7rem;font-weight:700;color:#334155;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:2px 8px;">${ev}</span>`).join('')}</div>` : ''}
                        <p class="prescription-desc">${card.description}</p>
                        <strong style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 6px;">
                            Recommended Action Steps:
                        </strong>
                        <ul class="presc-action-list">
                            ${card.action_items.map(act => `<li>${act}</li>`).join('')}
                        </ul>
                    </div>
                    <div class="presc-footer">
                        <span style="color: #64748b;">Estimated CapEx:</span>
                        <strong style="color: ${card.capex_estimate > 0 ? '#07095a' : '#059669'}; font-size: 0.95rem;">
                            ${card.capex_estimate > 0 ? '₱' + Number(card.capex_estimate).toLocaleString() : 'Operational Budget'}
                        </strong>
                    </div>
                </div>
            `).join('');
        } else {
            highContainer.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 36px; background: #f8fafc; border-radius: 12px; color: #059669; font-weight: 700;">
                    <i data-lucide="check-circle" style="width: 36px; height: 36px; margin-bottom: 8px;"></i>
                    <p style="margin: 0;">No immediate room deficits detected under current parameters. Campus capacity is adequate.</p>
                </div>
            `;
        }
    }

    if (window.lucide) {
        lucide.createIcons();
    }
}

function switchFacilityTab(tab) {
    const isBaseline = (tab === 'baseline');
    document.getElementById('facilityBaselineView').style.display = isBaseline ? 'block' : 'none';
    document.getElementById('facilityRoomsView').style.display = isBaseline ? 'none' : 'block';
    document.getElementById('btnShowBaseline').classList.toggle('active', isBaseline);
    document.getElementById('btnShowRooms').classList.toggle('active', !isBaseline);

    const titleElem = document.getElementById('facilityViewHeaderTitle');
    const subElem = document.getElementById('facilityViewHeaderSubtitle');
    if (titleElem && subElem) {
        titleElem.textContent = isBaseline
            ? 'Tier 1: Current Enrollment & Capacity Baseline'
            : 'Physical Campus Classroom Inventory';
        subElem.textContent = isBaseline
            ? 'Descriptive state of active enrollments vs physical classroom allocations'
            : 'Registered physical rooms, capacity seating, and building allocations at CCA';
    }
}

function switchStrategyTab(tab) {
    const tabHigh = document.getElementById('tabContentHigh');
    const tabLow  = document.getElementById('tabContentLow');
    const btnHigh = document.getElementById('tabBtnHighSurge');
    const btnLow  = document.getElementById('tabBtnLowEnrollment');

    if (tab === 'high') {
        tabHigh.style.display = 'block';
        tabLow.style.display  = 'none';
        btnHigh.classList.add('active');
        btnLow.classList.remove('active');
    } else {
        tabHigh.style.display = 'none';
        tabLow.style.display  = 'block';
        btnHigh.classList.remove('active');
        btnLow.classList.add('active');
    }
}
</script>
@endsection
