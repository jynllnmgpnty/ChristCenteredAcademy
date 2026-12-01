@extends('layouts.dashboard')

@section('title', 'Analytics Dashboard - Admin')
@section('page_title', 'Analytics Dashboard')

@section('content')
<style>
/* ── CCA Analytics Dashboard Modernized Design System ── */
.analytics-page {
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
  --cca-shadow-sm: 0 1px 3px rgba(7, 9, 90, 0.04);
  --cca-shadow: 0 4px 20px rgba(7, 9, 90, 0.05);
  --cca-shadow-hover: 0 8px 26px rgba(7, 9, 90, 0.09);

  font-family: var(--cca-font-body);
  color: #1e293b;
  padding-bottom: 40px;
}

.analytics-page * { box-sizing: border-box; }

.analytics-page h1,
.analytics-page h2,
.analytics-page h3,
.analytics-page h4,
.analytics-page h5,
.analytics-page .num,
.analytics-page .big,
.analytics-page .sec-title,
.analytics-page .btn,
.analytics-page .tab-btn {
  font-family: var(--cca-font-heading);
}

/* ===== 1. Signature CCA Admin Hero Banner ===== */
.analytics-page .admin-hero-banner {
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
.analytics-page .admin-hero-banner::after {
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
.analytics-page .hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 222, 27, 0.15);
  border: 1px solid rgba(255, 222, 27, 0.4);
  padding: 4px 14px;
  border-radius: 999px;
  margin-bottom: 10px;
}
.analytics-page .hero-badge span {
  color: #ffde1b;
  font-size: 0.76rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-family: var(--cca-font-heading);
}
.analytics-page .hero-title {
  color: #ffffff;
  font-size: clamp(1.4rem, 2.3vw, 1.85rem);
  font-weight: 900;
  margin: 0 0 6px 0;
  letter-spacing: -0.02em;
}
.analytics-page .hero-subtitle {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.9rem;
  margin: 0;
  line-height: 1.5;
  max-width: 680px;
}
.analytics-page .hero-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  z-index: 2;
}
.analytics-page .sy-select-box {
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.25);
  border-radius: 10px;
  padding: 8px 14px;
  color: #ffffff;
  font-size: 0.85rem;
  font-weight: 700;
  outline: none;
  cursor: pointer;
  transition: all 0.2s ease;
  backdrop-filter: blur(4px);
}
.analytics-page .sy-select-box option {
  background: #07095a;
  color: #ffffff;
}
.analytics-page .sy-select-box:hover,
.analytics-page .sy-select-box:focus {
  background: rgba(255, 255, 255, 0.2);
  border-color: #ffde1b;
}
.analytics-page .btn-hero-action {
  background: #ffde1b;
  color: #07095a;
  border: 0;
  padding: 9px 18px;
  border-radius: 10px;
  font-weight: 800;
  font-size: 0.82rem;
  letter-spacing: 0.03em;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
  font-family: var(--cca-font-heading);
}
.analytics-page .btn-hero-action:hover {
  background: #facc15;
  color: #030443;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 222, 27, 0.35);
}
.analytics-page .btn-hero-outline {
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.3);
  padding: 9px 16px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.82rem;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  text-decoration: none;
  transition: all 0.2s ease;
  font-family: var(--cca-font-heading);
}
.analytics-page .btn-hero-outline:hover {
  background: rgba(255, 255, 255, 0.2);
  border-color: #ffffff;
  color: #ffffff;
  transform: translateY(-1px);
}

/* ===== 2. Master Executive 4-KPI Tiles ===== */
.analytics-page .kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
  margin-bottom: 26px;
}
.analytics-page .kpi-tile {
  background: var(--cca-panel);
  border-radius: 16px;
  padding: 22px;
  box-shadow: var(--cca-shadow);
  border: 1px solid var(--cca-line);
  position: relative;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.analytics-page .kpi-tile:hover {
  transform: translateY(-3px);
  box-shadow: var(--cca-shadow-hover);
  border-color: #cbd5e1;
}
.analytics-page .kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 12px;
}
.analytics-page .kpi-label {
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--cca-muted);
  display: block;
  font-family: var(--cca-font-heading);
}
.analytics-page .kpi-icon-wrap {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.analytics-page .kpi-icon-wrap svg {
  width: 22px;
  height: 22px;
  stroke: currentColor;
  stroke-width: 2.2;
}
.analytics-page .kpi-value {
  font-size: 2.05rem;
  font-weight: 900;
  line-height: 1.1;
  color: var(--cca-navy);
  letter-spacing: -0.02em;
  margin-bottom: 6px;
  font-family: var(--cca-font-heading);
}
.analytics-page .kpi-subtext {
  font-size: 0.8rem;
  color: var(--cca-muted);
  line-height: 1.45;
  font-weight: 500;
}
.analytics-page .kpi-subtext b {
  color: #1e293b;
  font-weight: 700;
}
.analytics-page .kpi-bar {
  height: 5px;
  background: #f1f5f9;
  border-radius: 999px;
  margin-top: 14px;
  overflow: hidden;
  display: flex;
}
.analytics-page .kpi-bar-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.6s ease;
}

/* ===== 3. Modernized Navigation Tabs ===== */
.analytics-page .nav-tabs-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #ffffff;
  border-radius: 14px;
  padding: 6px;
  margin-bottom: 24px;
  border: 1px solid var(--cca-line);
  box-shadow: var(--cca-shadow-sm);
  overflow-x: auto;
}
.analytics-page .tab-btn {
  background: transparent;
  border: 0;
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.88rem;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
  transition: all 0.2s ease;
}
.analytics-page .tab-btn svg {
  width: 17px;
  height: 17px;
  stroke: currentColor;
  stroke-width: 2.2;
  transition: transform 0.2s ease;
}
.analytics-page .tab-btn:hover {
  color: var(--cca-navy);
  background: #f8fafc;
}
.analytics-page .tab-btn.active {
  background: var(--cca-navy);
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
}
.analytics-page .tab-btn.active svg {
  stroke: #ffde1b;
}

/* ===== 4. Tier Panels ===== */
.analytics-page .tier-panel {
  display: none;
  animation: panelFade 0.3s ease;
}
.analytics-page .tier-panel.active {
  display: block;
}
@keyframes panelFade {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Section Group Headers */
.analytics-page .sec-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #ffffff;
  border-radius: 14px;
  padding: 16px 20px;
  border: 1px solid var(--cca-line);
  margin: 28px 0 16px;
  box-shadow: var(--cca-shadow-sm);
}
.analytics-page .sec-banner:first-of-type {
  margin-top: 0;
}
.analytics-page .sec-left {
  display: flex;
  align-items: center;
  gap: 12px;
}
.analytics-page .sec-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #eff6ff;
  color: #1d4ed8;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.analytics-page .sec-icon svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
}
.analytics-page .sec-title {
  font-size: 1.05rem;
  font-weight: 800;
  color: var(--cca-navy);
  margin: 0;
  letter-spacing: -0.01em;
}
.analytics-page .sec-desc {
  font-size: 0.8rem;
  color: var(--cca-muted);
  margin: 2px 0 0;
}

/* Domain Layout Grids */
.analytics-page .domain-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
  margin-bottom: 20px;
}
.analytics-page .domain-grid-3 {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-bottom: 20px;
}
.analytics-page .domain-grid-21 {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

/* Unified Visual Card */
.analytics-page .data-card {
  background: #ffffff;
  border-radius: 16px;
  padding: 22px;
  border: 1px solid var(--cca-line);
  box-shadow: var(--cca-shadow);
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.analytics-page .card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 18px;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 14px;
}
.analytics-page .card-title {
  font-size: 1rem;
  font-weight: 800;
  color: var(--cca-navy);
  margin: 0 0 4px;
}
.analytics-page .card-subtitle {
  font-size: 0.8rem;
  color: var(--cca-muted);
  margin: 0;
}

/* Segmented Switch Buttons inside Cards */
.analytics-page .segment-switch {
  display: inline-flex;
  background: #f1f5f9;
  border-radius: 999px;
  padding: 3px;
  gap: 2px;
}
.analytics-page .segment-switch button {
  border: 0;
  background: transparent;
  padding: 5px 12px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: var(--cca-font-heading);
}
.analytics-page .segment-switch button.active {
  background: var(--cca-navy);
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(7, 9, 90, 0.15);
}

/* Calibrated Chart SVG Containers */
.analytics-page .chart-wrap {
  position: relative;
  width: 100%;
}
.analytics-page .chart-svg {
  width: 100%;
  height: auto;
  overflow: visible;
  display: block;
}

/* Interactive Floating Tooltip */
.analytics-page .chart-tooltip {
  position: absolute;
  background: #07095a;
  color: #ffffff;
  padding: 8px 12px;
  border-radius: 8px;
  font-size: 0.75rem;
  font-weight: 600;
  pointer-events: none;
  opacity: 0;
  transform: translate(-50%, -100%);
  transition: opacity 0.15s ease, transform 0.15s ease;
  box-shadow: 0 4px 14px rgba(7, 9, 90, 0.3);
  z-index: 100;
  white-space: nowrap;
}
.analytics-page .chart-tooltip::after {
  content: "";
  position: absolute;
  top: 100%;
  left: 50%;
  transform: translateX(-50%);
  border: 5px solid transparent;
  border-top-color: #07095a;
}
.analytics-page .chart-tooltip.show {
  opacity: 1;
}

/* Donut & Legends */
.analytics-page .donut-layout {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 24px;
  flex-wrap: wrap;
  padding: 10px 0;
}
.analytics-page .donut-circle-wrap {
  position: relative;
  width: 140px;
  height: 140px;
  flex-shrink: 0;
}
.analytics-page .donut-circle-wrap svg {
  width: 100%;
  height: 100%;
  transform: rotate(-90deg);
}
.analytics-page .donut-center-info {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  pointer-events: none;
}
.analytics-page .donut-center-num {
  font-size: 1.35rem;
  font-weight: 900;
  color: var(--cca-navy);
  line-height: 1;
  font-family: var(--cca-font-heading);
}
.analytics-page .donut-center-label {
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #64748b;
  margin-top: 4px;
  letter-spacing: 0.05em;
}
.analytics-page .donut-legend-list {
  flex: 1;
  min-width: 140px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.analytics-page .donut-legend-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.8rem;
}
.analytics-page .donut-legend-label {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #334155;
  font-weight: 600;
}
.analytics-page .donut-legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}
.analytics-page .donut-legend-val {
  font-weight: 800;
  color: var(--cca-navy);
}

/* Progress List Rows */
.analytics-page .prog-row {
  margin-bottom: 14px;
}
.analytics-page .prog-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.82rem;
  margin-bottom: 5px;
}
.analytics-page .prog-label {
  font-weight: 700;
  color: #1e293b;
}
.analytics-page .prog-value {
  font-weight: 800;
  color: var(--cca-navy);
}
.analytics-page .prog-track {
  height: 8px;
  background: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
}
.analytics-page .prog-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.5s ease;
}

/* Clean Tables */
.analytics-page .clean-table-wrap {
  overflow-x: auto;
  border-radius: 12px;
  border: 1px solid var(--cca-line);
}
.analytics-page .clean-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
  text-align: left;
}
.analytics-page .clean-table th {
  background: #f8fafc;
  color: #475569;
  font-weight: 800;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 10px 14px;
  border-bottom: 1px solid var(--cca-line);
  white-space: nowrap;
}
.analytics-page .clean-table td {
  padding: 11px 14px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  white-space: nowrap;
}
.analytics-page .clean-table tr:last-child td {
  border-bottom: 0;
}
.analytics-page .clean-table tr:hover td {
  background: #f8fafc;
}

/* Status Badges */
.analytics-page .status-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}
.analytics-page .status-chip.optimal { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.analytics-page .status-chip.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.analytics-page .status-chip.danger  { background: #fef2f2; color: #cf0707; border: 1px solid #fecaca; }
.analytics-page .status-chip.info    { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }

/* Prescriptive Action Playbooks */
.analytics-page .action-card {
  background: #ffffff;
  border-radius: 14px;
  border: 1px solid var(--cca-line);
  padding: 20px;
  box-shadow: var(--cca-shadow-sm);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.analytics-page .action-card.high-priority {
  border-left: 4px solid #cf0707;
}
.analytics-page .action-card.medium-priority {
  border-left: 4px solid #d97706;
}
.analytics-page .action-card.normal-priority {
  border-left: 4px solid #059669;
}
.analytics-page .action-steps {
  margin: 10px 0 14px 18px;
  font-size: 0.8rem;
  color: #475569;
  line-height: 1.6;
}
.analytics-page .evidence-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 6px 0 10px;
}
.analytics-page .evidence-pill {
  font-size: 0.7rem;
  font-weight: 700;
  color: #334155;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 2px 8px;
}
.analytics-page .cta-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 12px;
}
.analytics-page .cta-pill-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 0.74rem;
  font-weight: 700;
  color: #07095a;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  padding: 5px 10px;
  text-decoration: none;
  transition: all 0.15s ease;
}
.analytics-page .cta-pill-btn:hover {
  background: #07095a;
  color: #ffffff;
  border-color: #07095a;
}
.analytics-page .capex-summary-strip {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}
.analytics-page .capex-mini-stat {
  background: #ffffff;
  border: 1px solid var(--cca-line);
  border-radius: 12px;
  padding: 12px 14px;
  box-shadow: var(--cca-shadow-sm);
}
.analytics-page .capex-mini-label {
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: #64748b;
}
.analytics-page .capex-mini-val {
  font-size: 1.05rem;
  font-weight: 900;
  color: #07095a;
  margin-top: 2px;
}
@media (max-width: 900px) {
  .analytics-page .capex-summary-strip { grid-template-columns: repeat(2, 1fr); }
}
.analytics-page .ai-brief-card {
  background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
  border: 1px solid #bfdbfe;
  border-radius: 14px;
  padding: 18px 20px;
  margin-bottom: 20px;
  box-shadow: var(--cca-shadow-sm);
}
.analytics-page .ai-brief-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}
.analytics-page .ai-source-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.72rem;
  font-weight: 800;
  padding: 4px 10px;
  border-radius: 999px;
}
.analytics-page .ai-source-pill.gemini {
  background: #07095a;
  color: #ffde1b;
}
.analytics-page .ai-source-pill.fallback {
  background: #e2e8f0;
  color: #334155;
}
.analytics-page .ai-refresh-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.75rem;
  font-weight: 700;
  color: #07095a;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  padding: 6px 12px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.analytics-page .ai-refresh-btn:hover:not(:disabled) {
  background: #07095a;
  color: #ffffff;
  border-color: #07095a;
}
.analytics-page .ai-refresh-btn:disabled {
  opacity: 0.65;
  cursor: wait;
}
.analytics-page .ai-priorities-list {
  margin: 10px 0 0 18px;
  padding: 0;
  font-size: 0.8rem;
  color: #1e293b;
  line-height: 1.55;
}
.analytics-page .ai-enhanced-tag {
  font-size: 0.66rem;
  font-weight: 800;
  background: #07095a;
  color: #ffde1b;
  border-radius: 6px;
  padding: 2px 7px;
  margin-left: 6px;
}

/* Empty State */
.analytics-page .empty-state {
  display: grid;
  place-items: center;
  text-align: center;
  padding: 30px 16px;
  color: var(--cca-muted);
}
.analytics-page .empty-state b {
  color: var(--cca-navy);
  font-size: 0.95rem;
  display: block;
  margin-bottom: 4px;
}

/* Responsive Media Queries */
@media (max-width: 1080px) {
  .analytics-page .kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .analytics-page .domain-grid-2,
  .analytics-page .domain-grid-21,
  .analytics-page .domain-grid-3 { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .analytics-page .kpi-grid { grid-template-columns: 1fr; }
  .analytics-page .admin-hero-banner { padding: 20px; }
  .analytics-page .hero-actions { width: 100%; justify-content: flex-start; }
}
</style>

<div class="analytics-page">

  {{-- 1. Signature CCA Admin Hero Banner --}}
  <div class="admin-hero-banner">
    <div style="position: relative; z-index: 2; max-width: 760px;">
      <div class="hero-badge">
        <i data-lucide="bar-chart-3" style="width: 14px; height: 14px; color: #ffde1b;"></i>
        <span>Institutional Intelligence • DepEd Elementary K–6 Scope</span>
      </div>
      <h1 class="hero-title">Analytics Dashboard &amp; Strategic Command</h1>
      <p class="hero-subtitle">
        Consolidated enrollment pipeline, revenue collection velocity, Rubix ML cohort progression survival projections, and proactive parent retention diagnostics.
      </p>
    </div>

    <div class="admin-hero-actions hero-actions">
      {{-- Academic Year Selector --}}
      <select class="sy-select-box" id="sySelect" onchange="window.location.href='{{ route('admin.analytics.index') }}?school_year_id=' + this.value">
        @forelse($availableSchoolYears as $sy)
          <option value="{{ $sy->id }}" {{ (isset($selectedSchoolYear) && $selectedSchoolYear && $selectedSchoolYear->id == $sy->id) || (!isset($selectedSchoolYear) && $sy->is_current) ? 'selected' : '' }}>
            S.Y. {{ $sy->name }} {{ $sy->is_current ? '(Active Term)' : ($sy->isPast() ? '(Archived)' : '') }}
          </option>
        @empty
          <option>S.Y. 2026 – 2027</option>
        @endforelse
      </select>

      {{-- Export CSV Action --}}
      <a href="{{ route('admin.analytics.export', ['school_year_id' => $selectedSchoolYear?->id]) }}" class="btn btn-hero-glass btn-sm">
        <i data-lucide="download" style="color: #ffde1b;"></i> <span>EXPORT CSV</span>
      </a>

      {{-- Quick Link to Room Expansion & Facility Analytics --}}
      <a href="{{ route('admin.analytics.room-expansion', ['school_year_id' => $selectedSchoolYear?->id]) }}" class="btn btn-hero-gold btn-sm" title="Room Expansion &amp; Facility Analytics">
        <i data-lucide="building-2"></i> <span>Facility Analytics</span>
      </a>
    </div>
  </div>

  {{-- Historical Term Alert Banner if viewing past year --}}
  @if(isset($selectedSchoolYear) && $selectedSchoolYear && ($selectedSchoolYear->isPast() || !$selectedSchoolYear->is_current))
    <div style="background: #fffbeb; border: 1px solid #fef08a; border-left: 4px solid #eab308; padding: 12px 18px; border-radius: 12px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
      <div style="display: flex; align-items: center; gap: 10px;">
        <i data-lucide="archive" style="width: 20px; height: 20px; color: #ca8a04;"></i>
        <span style="font-size: 0.88rem; color: #854d0e; font-weight: 600;">
          Viewing Historical Analytics for <strong>S.Y. {{ $selectedSchoolYear->name }}</strong>. Current active term census remains untouched.
        </span>
      </div>
      @php
        $activeSy = $availableSchoolYears->firstWhere('is_current', true);
      @endphp
      @if($activeSy)
        <a href="{{ route('admin.analytics.index', ['school_year_id' => $activeSy->id]) }}" style="color: #07095a; font-size: 0.82rem; font-weight: 800; text-decoration: underline;">
          Return to Active Term (S.Y. {{ $activeSy->name }}) &rarr;
        </a>
      @endif
    </div>
  @endif

  {{-- 2. Master Executive 4-KPI Tiles --}}
  <div class="kpi-grid">
    {{-- Tile 1: Census Baseline --}}
    <div class="kpi-tile">
      <div>
        <div class="kpi-top">
          <span class="kpi-label">Census Baseline Students</span>
          <div class="kpi-icon-wrap" style="background: #eff6ff; color: #2563eb;">
            <i data-lucide="users"></i>
          </div>
        </div>
        <div class="kpi-value">{{ $analytics['descriptive']['total_active_students'] }}</div>
        <div class="kpi-subtext">
          Projected <b>{{ $analytics['predictive']['projected_year_3'] }}</b> by {{ $analytics['predictive']['school_years']['year_3'] ?? 'Year 3' }}
        </div>
      </div>
      <div class="kpi-bar">
        <div class="kpi-bar-fill" style="width: 100%; background: #2563eb;"></div>
      </div>
    </div>

    {{-- Tile 2: Officially Enrolled Funnel --}}
    <div class="kpi-tile">
      <div>
        <div class="kpi-top">
          <span class="kpi-label">Officially Enrolled</span>
          <div class="kpi-icon-wrap" style="background: #ecfdf5; color: #059669;">
            <i data-lucide="user-check"></i>
          </div>
        </div>
        <div class="kpi-value">{{ $enrolled }} / {{ $totalRegistered }}</div>
        <div class="kpi-subtext">
          <b>{{ $conversionRate }}%</b> enrolled · <b>{{ $dropped }}</b> dropped · <b>{{ $transferred ?? 0 }}</b> transferred
        </div>
      </div>
      <div class="kpi-bar">
        <div class="kpi-bar-fill" style="width: {{ $conversionRate }}%; background: #059669;"></div>
      </div>
    </div>

    {{-- Tile 3: Pending Receivables --}}
    <div class="kpi-tile">
      <div>
        <div class="kpi-top">
          <span class="kpi-label">Pending Receivables</span>
          <div class="kpi-icon-wrap" style="background: #fffbeb; color: #d97706;">
            <i data-lucide="wallet"></i>
          </div>
        </div>
        <div class="kpi-value" style="color: #d97706;">₱{{ number_format($pendingCollections, 2) }}</div>
        <div class="kpi-subtext">
          <b>{{ $pendingCount }}</b> unsettled {{ \Illuminate\Support\Str::plural('student', $pendingCount) }} ({{ $pendingFeeItemsCount ?? $pendingCount }} fee items) · <b>₱{{ number_format($totalRevenue, 2) }}</b> collected
        </div>
      </div>
      @php
        $totFin = max(1, $totalRevenue + $pendingCollections);
        $revPct = round(($totalRevenue / $totFin) * 100);
      @endphp
      <div class="kpi-bar">
        <div class="kpi-bar-fill" style="width: {{ $revPct }}%; background: #059669;"></div>
      </div>
    </div>

    {{-- Tile 4: Parent Satisfaction & Retention --}}
    @php
      $feedbackTotal = (int) ($sentimentStats['total'] ?? 0);
      $isFeedbackReliable = (bool) ($sentimentStats['is_statistically_reliable'] ?? ($feedbackTotal >= 5));
    @endphp
    <div class="kpi-tile">
      <div>
        <div class="kpi-top">
          <span class="kpi-label">Parent Satisfaction</span>
          <div class="kpi-icon-wrap" style="background: #fdf2f8; color: #db2777;">
            <i data-lucide="heart-handshake"></i>
          </div>
        </div>
        <div class="kpi-value" style="color: #db2777; display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap;">
          <span>{{ $feedbackTotal > 0 ? ($sentimentStats['satisfaction_index'] ?? 100) . '%' : 'N/A' }}</span>
          @if($feedbackTotal > 0 && !$isFeedbackReliable)
            <span style="font-size: 0.68rem; font-weight: 800; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 999px; padding: 2px 8px;">Low Sample (n={{ $feedbackTotal }})</span>
          @endif
        </div>
        <div class="kpi-subtext">
          <b>{{ $feedbackTotal }}</b> feedbacks · <b>{{ $sentimentStats['high_risk'] ?? 0 }}</b> churn alerts
        </div>
      </div>
      <div class="kpi-bar">
        <div class="kpi-bar-fill" style="width: {{ ($sentimentStats['satisfaction_index'] ?? 100) }}%; background: #db2777;"></div>
      </div>
    </div>
  </div>

  {{-- 3. Modernized Navigation Tabs --}}
  <div class="nav-tabs-bar" role="tablist">
    <button class="tab-btn active" data-tab="descriptive" role="tab">
      <i data-lucide="activity"></i> Descriptive Analytics (Current State)
    </button>
    <button class="tab-btn" data-tab="predictive" role="tab">
      <i data-lucide="trending-up"></i> Predictive Analytics (Rubix ML)
    </button>
    <button class="tab-btn" data-tab="prescriptive" role="tab">
      <i data-lucide="shield-alert"></i> Prescriptive Analytics (Action Plans)
    </button>
    <a href="{{ route('admin.analytics.document-requests') }}" class="tab-btn" style="text-decoration: none;">
      <i data-lucide="file-clock"></i> Document Predictive Analytics
    </a>
  </div>

  {{-- =========================================================================
       TIER 1: DESCRIPTIVE ANALYTICS (CURRENT OPERATIONAL STATE)
       ========================================================================= --}}
  <div class="tier-panel active" id="descriptive">

    {{-- Domain 1: Admissions Pipeline & Grade Census --}}
    <div class="sec-banner">
      <div class="sec-left">
        <div class="sec-icon"><i data-lucide="graduation-cap"></i></div>
        <div>
          <h3 class="sec-title">Domain 1: Admissions Pipeline &amp; Pupil Census</h3>
          <p class="sec-desc">Application funnel progression, per-grade intake counts, and official learner registrations.</p>
        </div>
      </div>
      <span class="status-chip optimal">Active Census: {{ $totalActive }} Learners</span>
    </div>

    {{-- SIS Enrollment Status & Institutional Retention Strip --}}
    <div style="background: #ffffff; border-radius: 14px; border: 1.5px solid #e2e8f0; padding: 14px 18px; margin-bottom: 20px; box-shadow: var(--cca-shadow-sm); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
      <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <span style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-right: 4px;">SIS Status Breakdown:</span>
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(5, 150, 105, 0.1); border: 1px solid rgba(5, 150, 105, 0.25); padding: 4px 10px; border-radius: 999px;">
          <span style="width: 7px; height: 7px; border-radius: 50%; background: #059669;"></span>
          <span style="font-size: 0.76rem; font-weight: 800; color: #065f46;">Enrolled: {{ number_format($enrolled) }}</span>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.25); padding: 4px 10px; border-radius: 999px;">
          <span style="width: 7px; height: 7px; border-radius: 50%; background: #f59e0b;"></span>
          <span style="font-size: 0.76rem; font-weight: 800; color: #92400e;">Pending: {{ number_format($pending) }}</span>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(207, 7, 7, 0.08); border: 1px solid rgba(207, 7, 7, 0.2); padding: 4px 10px; border-radius: 999px;">
          <span style="width: 7px; height: 7px; border-radius: 50%; background: #cf0707;"></span>
          <span style="font-size: 0.76rem; font-weight: 800; color: #991b1b;">Dropped: {{ number_format($dropped) }}</span>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.2); padding: 4px 10px; border-radius: 999px;">
          <span style="width: 7px; height: 7px; border-radius: 50%; background: #2563eb;"></span>
          <span style="font-size: 0.76rem; font-weight: 800; color: #1e40af;">Transferred: {{ number_format($transferred ?? 0) }}</span>
        </div>
      </div>
      <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 6px;">
          <i data-lucide="shield-check" style="width: 17px; height: 17px; color: #059669;"></i>
          <span style="font-size: 0.78rem; color: #475569;">Retention Rate:</span>
          <strong style="font-size: 0.92rem; font-weight: 900; color: #07095a;">{{ $retentionRate }}%</strong>
        </div>
        <a href="{{ route('admin.students.index') }}" class="btn-hero-action" style="padding: 4px 10px; font-size: 0.72rem; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
          <span>SIS Directory</span> &rarr;
        </a>
      </div>
    </div>

    <div class="domain-grid-2">
      {{-- Card A: Enrollment Pipeline Funnel --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title">Admissions Pipeline &amp; Demographics</h4>
            <p class="card-subtitle">Registration progression, portal adoption &amp; gender demographics</p>
          </div>
          <span class="status-chip info">{{ $totalRegistered }} Registered</span>
        </div>
        <div id="funnelContainer"></div>
      </div>

      {{-- Card B: Grade-Level Intake & Recent Registrations (Segmented) --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title" id="intakeCardTitle">Intake by Grade Level</h4>
            <p class="card-subtitle" id="intakeCardSub">Enrolled vs pending per elementary grade</p>
          </div>
          <div class="segment-switch">
            <button class="active" id="btnShowIntake" onclick="switchIntakeView('intake')">By Grade</button>
            <button id="btnShowRecent" onclick="switchIntakeView('recent')">Recent Roster</button>
          </div>
        </div>
        <div id="intakeViewContainer">
          <div id="intakeBarsWrap"></div>
        </div>
        <div id="recentViewContainer" style="display: none;">
          <div id="recentRosterWrap"></div>
        </div>
      </div>
    </div>

    {{-- Domain 2: Financial Health & Collection Velocity --}}
    <div class="sec-banner">
      <div class="sec-left">
        <div class="sec-icon" style="background:#ecfdf5;color:#059669;"><i data-lucide="receipt"></i></div>
        <div>
          <h3 class="sec-title">Domain 2: Financial Health &amp; Inflows</h3>
          <p class="sec-desc">6-month rolling gross revenue velocity, payment method distribution, and outstanding tuition balances.</p>
        </div>
      </div>
      <span class="status-chip optimal">Gross Inflow: ₱{{ number_format($totalRevenue, 2) }}</span>
    </div>

    <div class="domain-grid-2">
      {{-- Card A: Calibrated 6-Month Rolling Revenue Chart --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title">Monthly Revenue Velocity</h4>
            <p class="card-subtitle">Calibrated gross collections across the rolling 6-month period</p>
          </div>
          <span class="status-chip optimal"><i data-lucide="trending-up" style="width:12px;height:12px;"></i> Inflow Trend</span>
        </div>
        <div class="chart-wrap" id="revChartWrap">
          <div class="chart-tooltip" id="revTooltip"></div>
          <div id="calibratedRevChart"></div>
        </div>
      </div>

      {{-- Card B: Inflow Channels & Receivables Analysis --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title">Payment Channels &amp; Receivables</h4>
            <p class="card-subtitle">Gateway breakdown and unsettled student fee obligations</p>
          </div>
          <span class="status-chip warning">₱{{ number_format($pendingCollections, 2) }} Pending</span>
        </div>
        <div class="donut-layout">
          <div class="donut-circle-wrap">
            <div id="payDonutSvg"></div>
            <div class="donut-center-info">
              <span class="donut-center-num">{{ round(($totalRevenue / max(1, $totalRevenue + $pendingCollections)) * 100) }}%</span>
              <span class="donut-center-label">Collected</span>
            </div>
          </div>
          <div class="donut-legend-list" id="payLegendList"></div>
        </div>
        {{-- Receivables balance progress --}}
        <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
          <div class="prog-row">
            <div class="prog-head">
              <span class="prog-label">Gross Collections</span>
              <span class="prog-value" style="color:#059669;">₱{{ number_format($totalRevenue, 2) }}</span>
            </div>
            <div class="prog-track">
              <div class="prog-fill" style="width: {{ round(($totalRevenue / max(1, $totalRevenue + $pendingCollections)) * 100) }}%; background: #059669;"></div>
            </div>
          </div>
          <div class="prog-row" style="margin-bottom:0;">
            <div class="prog-head">
              <span class="prog-label">Outstanding Receivables ({{ $pendingCount }} accounts)</span>
              <span class="prog-value" style="color:#d97706;">₱{{ number_format($pendingCollections, 2) }}</span>
            </div>
            <div class="prog-track">
              <div class="prog-fill" style="width: {{ 100 - round(($totalRevenue / max(1, $totalRevenue + $pendingCollections)) * 100) }}%; background: #d97706;"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- Domain 3: Campus Capacity & Parent Retention Diagnostics --}}
    <div class="sec-banner">
      <div class="sec-left">
        <div class="sec-icon" style="background:#fffbeb;color:#d97706;"><i data-lucide="building"></i></div>
        <div>
          <h3 class="sec-title">Domain 3: Campus Capacity &amp; Parent Retention</h3>
          <p class="sec-desc">Elementary classroom physical capacity utilization and parent satisfaction NLP scoring.</p>
        </div>
      </div>
      <a href="{{ route('admin.analytics.room-expansion') }}" class="btn-hero-action" style="padding: 6px 14px; font-size: 0.75rem;">
        Facility Expansion Hub &rarr;
      </a>
    </div>

    <div class="domain-grid-2">
      {{-- Card A: Room Utilization Baseline (Segmented Table / Inventory) --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title">Campus Classroom Inventory</h4>
            <p class="card-subtitle">Physical allocations vs active census ({{ $capacity }} seats/room)</p>
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <div class="segment-switch">
              <button class="active" id="btnShowBaseline" onclick="switchFacilityView('baseline')">Grade Capacity</button>
              <button id="btnShowRooms" onclick="switchFacilityView('rooms')">Room Roster</button>
            </div>
            <a href="{{ route('admin.analytics.room-expansion') }}" class="btn-card-arrow" title="Room Expansion &amp; Facility Analytics" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:8px;padding:5px 10px;font-size:0.75rem;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
              <span>Facility Analytics</span> &rarr;
            </a>
          </div>
        </div>
        <div id="facilityBaselineView">
          <div class="clean-table-wrap">
            <table class="clean-table" id="tier1Table"></table>
          </div>
        </div>
        <div id="facilityRoomsView" style="display: none;">
          <div class="domain-grid-2" id="roomsListGrid" style="gap:10px;margin-bottom:0;"></div>
        </div>
      </div>

      {{-- Card B: Parent Sentiment & Retention Diagnostics --}}
      <div class="data-card">
        <div class="card-header">
          <div>
            <h4 class="card-title">Parent Sentiment Diagnostics</h4>
            <p class="card-subtitle">NLP feedback analysis &amp; churn vulnerability</p>
          </div>
          <span class="status-chip {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? 'danger' : 'optimal' }}">
            {{ $sentimentStats['high_risk'] ?? 0 }} High Risk Alerts
          </span>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
          <div>
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Satisfaction Index</span>
            <div style="font-size: 1.6rem; font-weight: 900; color: #07095a; line-height: 1.1; font-family: var(--cca-font-heading);">
              {{ ($sentimentStats['total'] ?? 0) > 0 ? ($sentimentStats['satisfaction_index'] ?? 100) . '%' : 'N/A' }}
            </div>
          </div>
          <div style="text-align: right;">
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Recorded Feedback</span>
            <div style="font-size: 1.1rem; font-weight: 800; color: #1e293b;">
              {{ $sentimentStats['total'] ?? 0 }} Submissions
            </div>
          </div>
        </div>

        {{-- Rating Distribution Breakdown --}}
        <div style="display: flex; flex-direction: column; gap: 8px;">
          @for($st = 5; $st >= 1; $st--)
            @php
              $cnt = $ratingDistribution[$st] ?? 0;
              $pct = round(($cnt / max(1, $sentimentStats['total'] ?? 0)) * 100);
            @endphp
            <div class="prog-row" style="margin-bottom: 6px;">
              <div class="prog-head" style="font-size: 0.78rem;">
                <span style="display: flex; align-items: center; gap: 4px;">
                  @for($s = 1; $s <= $st; $s++) <i data-lucide="star" style="width:11px;height:11px;color:#f59e0b;fill:#f59e0b;"></i> @endfor
                  <span style="margin-left: 4px; color: #475569; font-weight: 600;">{{ $st }} Stars</span>
                </span>
                <span class="prog-value">{{ $cnt }} ({{ $pct }}%)</span>
              </div>
              <div class="prog-track" style="height: 6px;">
                <div class="prog-fill" style="width: {{ max(2, $pct) }}%; background: #f59e0b;"></div>
              </div>
            </div>
          @endfor
        </div>

        {{-- Category Sentiment Breakdown --}}
        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f1f5f9;">
          <h5 style="font-size: 0.82rem; font-weight: 800; color: #07095a; margin: 0 0 8px;">Category Sentiment</h5>
          @if(!empty($categoryBreakdown))
            @foreach($categoryBreakdown as $catName => $catCount)
              @php
                $catPct = round(($catCount / max(1, $sentimentStats['total'] ?? 0)) * 100);
              @endphp
              <div class="prog-row" style="margin-bottom: 6px;">
                <div class="prog-head" style="font-size: 0.76rem;">
                  <span class="prog-label">{{ $catName }}</span>
                  <span class="prog-value">{{ $catCount }} ({{ $catPct }}%)</span>
                </div>
                <div class="prog-track" style="height: 6px;">
                  <div class="prog-fill" style="width: {{ max(3, $catPct) }}%; background: #2563eb;"></div>
                </div>
              </div>
            @endforeach
          @endif
          <div style="font-size: 0.74rem; color: #64748b; margin-top: 8px;">
            {{ $sentimentStats['total'] ?? 0 }} recorded submissions analyzed
          </div>
        </div>

        @if(($sentimentStats['high_risk'] ?? 0) > 0)
          <div style="margin-top: 14px; padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; display: flex; align-items: center; justify-content: space-between;">
            <div style="font-size: 0.8rem; color: #991b1b; font-weight: 700;">
              <i data-lucide="alert-triangle" style="width:14px;height:14px;display:inline-block;vertical-align:middle;margin-right:4px;"></i>
              {{ $sentimentStats['high_risk'] }} families flagged for potential churn.
            </div>
            <a href="{{ route('admin.feedback.index') }}" style="color: #991b1b; font-weight: 800; font-size: 0.78rem; text-decoration: underline;">
              Review Alerts &rarr;
            </a>
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- =========================================================================
       TIER 2: PREDICTIVE ANALYTICS (RUBIX ML FORECASTS & SIMULATION)
       ========================================================================= --}}
  <div class="tier-panel" id="predictive">

    {{-- Algorithm & Model Context Banner --}}
    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 14px 20px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
      <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 36px; height: 36px; border-radius: 10px; background: #dcfce7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
          <i data-lucide="cpu" style="width: 20px; height: 20px; color: #16a34a;"></i>
        </div>
        <div>
          <div style="font-size: 0.88rem; color: #166534; font-weight: 700;">
            Authoritative Machine Learning Model: {{ $analytics['model']['algorithm'] ?? 'Ridge Regression (Cohort Progression Survival Model)' }}
          </div>
          <div style="font-size: 0.76rem; color: #15803d; font-weight: 500;">
            Baseline: {{ $analytics['descriptive']['baseline_school_year'] ?? 'Current Term' }} · DepEd Order 47 Regulatory Threshold: {{ $capacity }} Pupils/Room
          </div>
        </div>
      </div>
      <div style="display: flex; align-items: center; gap: 10px;">
        <span class="status-chip optimal">DepEd Standard: {{ $capacity }} Pupils/Room</span>
        <a href="{{ route('admin.analytics.room-expansion', ['school_year_id' => $selectedSchoolYear?->id]) }}" class="cca-action-btn view" style="padding: 7px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; background: #07095a; color: #ffffff; border: 1px solid #07095a;">
          <i data-lucide="building-2" style="width: 14px; height: 14px;"></i>
          Facility &amp; Capacity Planning Console &rarr;
        </a>
      </div>
    </div>

    {{-- 3-Year Forecast Visuals --}}
    <div class="data-card" style="margin-bottom: 22px;">
      <div class="card-header" style="flex-wrap: wrap; gap: 12px; align-items: center;">
        <div>
          <h4 class="card-title">3-Year Enrollment &amp; Room Demand Forecast</h4>
          <p class="card-subtitle">Cohort progression survival projections across 3 academic cycles</p>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
          {{-- Historical Range Selector --}}
          <div style="display: flex; align-items: center; gap: 6px;">
            <span style="font-size: 0.74rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">History:</span>
            <div class="segment-switch" id="forecastHistorySwitch">
              <button data-h="0">Current Only</button>
              <button class="active" data-h="1">1 Past Yr</button>
              <button data-h="2">2 Past Yrs</button>
              <button data-h="3">3 Past Yrs</button>
              <button data-h="all">All Past</button>
            </div>
          </div>

          {{-- Chart Mode Switch --}}
          <div class="segment-switch" id="forecastModeSwitch">
            <button class="active" data-m="line">Line Chart</button>
            <button data-m="bar">Bar Chart</button>
          </div>
        </div>
      </div>

      {{-- Grade Filter Pills (solves the spaghetti chart problem) --}}
      <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;" id="forecastGradeFilters">
        <button class="status-chip info active" data-filter="all" style="cursor: pointer; border: 1px solid #bfdbfe;">All Grades</button>
        @foreach(['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $gTag)
          <button class="status-chip" data-filter="{{ $gTag }}" style="cursor: pointer; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">{{ $gTag }}</button>
        @endforeach
        <span style="font-size: 0.74rem; color: #94a3b8; margin-left: 6px;">Click a grade to highlight trajectory</span>
      </div>

      <div class="chart-wrap" style="min-height: 280px;">
        <svg class="chart-svg" id="fc" viewBox="0 0 760 300"></svg>
      </div>

      <div style="margin-top: 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 12px 16px; font-size: 0.85rem; color: #065f46; display: flex; align-items: center; gap: 10px;">
        <i data-lucide="sparkles" style="width: 18px; height: 18px; color: #059669; flex-shrink: 0;"></i>
        <span><strong>Rubix ML Insight:</strong> {{ $analytics['predictive']['plain_insight_en'] ?? 'All grade levels projected remain within nominal capacity thresholds.' }}</span>
      </div>
    </div>

    {{-- Grade-by-Grade Projection Matrix Table --}}
    <div class="data-card">
      <div class="card-header">
        <div>
          <h4 class="card-title">Detailed Grade-by-Grade Projection Matrix</h4>
          <p class="card-subtitle">Estimates with ± error bands from Rubix ML ridge regression</p>
        </div>
      </div>
      <div class="clean-table-wrap">
        <table class="clean-table" id="matrixTable"></table>
      </div>
    </div>
  </div>

  {{-- =========================================================================
       TIER 3: PRESCRIPTIVE ANALYTICS (ACTIONABLE RECOMMENDATIONS)
       ========================================================================= --}}
  @php
    $prescriptiveData = $analytics['prescriptive'] ?? [];
    $surgeCount = count($prescriptiveData['high_surge'] ?? []);
    $lowCount = count($prescriptiveData['low_enrollment'] ?? []);
    $defaultScenario = $prescriptiveData['default_scenario'] ?? ($surgeCount > 0 ? 'surge' : ($lowCount > 0 ? 'low' : 'surge'));
    $capexSummary = $prescriptiveData['financial_capex'] ?? [];
    $prescriptiveCounts = $prescriptiveData['summary_counts'] ?? [];
  @endphp
  <div class="tier-panel" id="prescriptive">

    {{-- Scenario Switcher Banner --}}
    <div class="sec-banner">
      <div class="sec-left">
        <div class="sec-icon" style="background:#fef3c7;color:#d97706;"><i data-lucide="lightbulb"></i></div>
        <div>
          <h3 class="sec-title">Prescriptive Decision Engine</h3>
          <p class="sec-desc">Evidence-based recommendations calibrated from utilization, retention, billing exposure, and parent sentiment.</p>
        </div>
      </div>
      <div class="segment-switch" id="prescriptiveScenarioSwitch">
        <button class="{{ $defaultScenario === 'surge' ? 'active' : '' }}" data-s="surge">Surge Scenario ({{ $surgeCount }})</button>
        <button class="{{ $defaultScenario === 'low' ? 'active' : '' }}" data-s="low">Low Retention &amp; Growth ({{ $lowCount }})</button>
      </div>
    </div>

    {{-- Executive Impact & CapEx Summary Strip --}}
    <div class="capex-summary-strip">
      <div class="capex-mini-stat">
        <div class="capex-mini-label">Projected Room Deficit</div>
        <div class="capex-mini-val">{{ (int) ($capexSummary['total_rooms_needed'] ?? 0) }} {{ \Illuminate\Support\Str::plural('Room', (int) ($capexSummary['total_rooms_needed'] ?? 0)) }}</div>
      </div>
      <div class="capex-mini-stat">
        <div class="capex-mini-label">Estimated Expansion CapEx</div>
        <div class="capex-mini-val" style="color: {{ ($capexSummary['grand_total_capex'] ?? 0) > 0 ? '#cf0707' : '#059669' }};">
          {{ ($capexSummary['grand_total_capex'] ?? 0) > 0 ? '₱' . number_format((float) $capexSummary['grand_total_capex']) : '₱0 (Within Cap)' }}
        </div>
      </div>
      <div class="capex-mini-stat">
        <div class="capex-mini-label">Growth / Retention Flags</div>
        <div class="capex-mini-val">{{ (int) ($prescriptiveCounts['outreach'] ?? 0) + (int) ($prescriptiveCounts['under_enrolled'] ?? 0) }} Grades</div>
      </div>
      <div class="capex-mini-stat">
        <div class="capex-mini-label">Sentiment Confidence</div>
        <div class="capex-mini-val" style="color: {{ $isFeedbackReliable ? '#059669' : '#d97706' }};">
          {{ $feedbackTotal > 0 ? ($isFeedbackReliable ? 'Reliable' : 'Low Sample') . " (n={$feedbackTotal})" : 'No Submissions' }}
        </div>
      </div>
    </div>

    {{-- Executive Gemini AI Strategy Brief --}}
    <div class="ai-brief-card" id="aiExecutiveBriefCard"></div>

    {{-- Strategic Action Plans Grid --}}
    <div class="domain-grid-2" id="prescriptivePlansGrid" style="margin-bottom: 24px;"></div>

    {{-- Immediate Operational Quick-Action Cards --}}
    <div class="sec-banner" style="margin-top: 10px;">
      <div class="sec-left">
        <div class="sec-icon" style="background:#eff6ff;color:#2563eb;"><i data-lucide="zap"></i></div>
        <div>
          <h3 class="sec-title">Immediate Operational Interventions</h3>
          <p class="sec-desc">Live operational queues for tuition reminders, portal onboarding, and family feedback review.</p>
        </div>
      </div>
    </div>

    <div class="domain-grid-3">
      {{-- Card 1: Billing Reminders --}}
      <div class="action-card {{ $pendingCount > 0 ? 'medium-priority' : 'normal-priority' }}">
        <div>
          <span class="status-chip {{ $pendingCount > 0 ? 'warning' : 'optimal' }}" style="margin-bottom: 10px;">Finance &amp; Collections</span>
          <h4 style="font-size: 1rem; font-weight: 800; color: #07095a; margin: 0 0 6px;">Automated Billing Reminders</h4>
          <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
            Send notices to <strong style="color: #07095a;">{{ $pendingCount }} {{ \Illuminate\Support\Str::plural('student', $pendingCount) }}</strong> with outstanding tuition balances (₱{{ number_format($pendingCollections, 2) }}@if(($overdueStudentCount ?? 0) > 0), including <strong style="color:#cf0707;">{{ $overdueStudentCount }} past-due</strong>@endif).
          </p>
        </div>
        <a href="{{ route('admin.reminders.index') }}" class="btn-hero-action" style="justify-content: center; width: 100%;">
          <i data-lucide="bell" style="width: 14px; height: 14px;"></i> Schedule Reminders
        </a>
      </div>

      {{-- Card 2: Portal Onboarding / Verification Queue --}}
      <div class="action-card {{ ($pending > 0 || $portalPendingCount > 0) ? 'medium-priority' : 'normal-priority' }}">
        <div>
          <span class="status-chip {{ ($pending > 0 || $portalPendingCount > 0) ? 'info' : 'optimal' }}" style="margin-bottom: 10px;">
            {{ $pending > 0 ? 'Admissions Queue' : 'Portal Adoption' }}
          </span>
          <h4 style="font-size: 1rem; font-weight: 800; color: #07095a; margin: 0 0 6px;">
            {{ $pending > 0 ? 'Admissions Verification Queue' : 'Student & Parent Portal Onboarding' }}
          </h4>
          @if($pending > 0)
            <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
              <strong style="color: #07095a;">{{ $pending }} pending</strong> applicants awaiting verification to boost the current {{ $conversionRate }}% funnel conversion rate.
            </p>
          @else
            <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
              <strong style="color: #07095a;">{{ $portalPendingCount }} {{ \Illuminate\Support\Str::plural('account', $portalPendingCount) }}</strong> awaiting portal credential activation ({{ $portalAdoptionRate }}% of {{ $totalRegistered }} enrolled activated).
            </p>
          @endif
        </div>
        <a href="{{ route('admin.students.index', $pending > 0 ? ['status' => 'pending'] : []) }}" class="btn-hero-action" style="justify-content: center; width: 100%; background: #07095a; color: #ffffff;">
          <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> {{ $pending > 0 ? 'Open Verification Queue' : 'Manage Student Directory' }}
        </a>
      </div>

      {{-- Card 3: Parent Churn Priority --}}
      <div class="action-card {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? 'high-priority' : (($pendingFeedbackCount ?? 0) > 0 || !$isFeedbackReliable ? 'medium-priority' : 'normal-priority') }}">
        <div>
          <span class="status-chip {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? 'danger' : ((!$isFeedbackReliable) ? 'warning' : 'optimal') }}" style="margin-bottom: 10px;">
            {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? 'High Retention Alert' : (!$isFeedbackReliable ? 'Sample Expansion Needed' : 'Retention Normal') }}
          </span>
          <h4 style="font-size: 1rem; font-weight: 800; color: #07095a; margin: 0 0 6px;">Parent Sentiment &amp; Feedback Queue</h4>
          @if(($sentimentStats['high_risk'] ?? 0) > 0)
            <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
              <strong style="color: #cf0707;">{{ $sentimentStats['high_risk'] }} {{ \Illuminate\Support\Str::plural('family', $sentimentStats['high_risk']) }}</strong> flagged for potential churn. Immediate administrative consultation advised.
            </p>
          @elseif(!$isFeedbackReliable)
            <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
              Only <strong style="color: #07095a;">{{ $feedbackTotal }} feedback</strong> logged ({{ $pendingFeedbackCount ?? 0 }} pending review). Gather at least 5 responses before treating sentiment shifts as campus-wide risk.
            </p>
          @else
            <p style="font-size: 0.82rem; color: #64748b; line-height: 1.5; margin: 0 0 14px;">
              Sentiment is stable across {{ $feedbackTotal }} responses with {{ $pendingFeedbackCount ?? 0 }} pending submission(s) awaiting admin remark.
            </p>
          @endif
        </div>
        <a href="{{ route('admin.feedback.index') }}" class="btn-hero-action" style="justify-content: center; width: 100%; background: {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? '#cf0707' : '#059669' }}; color: #ffffff;">
          <i data-lucide="users" style="width: 14px; height: 14px;"></i> {{ ($sentimentStats['high_risk'] ?? 0) > 0 ? 'Review Churn Alerts' : 'View Feedback Log' }}
        </a>
      </div>
    </div>
  </div>

</div>

{{-- Data Serialization for High-Performance Chart Engines --}}
@php
  $jsGrades = array_keys($analytics['descriptive']['grade_breakdown'] ?? []);
  if (empty($jsGrades)) {
      $jsGrades = ['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];
  }
  $jsPrev = array_values(array_map(fn($g) => $g['previous_enrolled'] ?? 0, $analytics['descriptive']['grade_breakdown'] ?? []));
  $jsCur = array_values(array_map(fn($g) => $g['current_enrolled'] ?? 0, $analytics['descriptive']['grade_breakdown'] ?? []));
  $jsY1 = array_values(array_map(fn($g) => $g['projections']['year_1'] ?? 0, $analytics['predictive']['grade_analytics'] ?? []));
  $jsY2 = array_values(array_map(fn($g) => $g['projections']['year_2'] ?? 0, $analytics['predictive']['grade_analytics'] ?? []));
  $jsY3 = array_values(array_map(fn($g) => $g['projections']['year_3'] ?? 0, $analytics['predictive']['grade_analytics'] ?? []));
  $jsErr = array_values(array_map(fn($g) => $g['error_margin'] ?? [1, 2], $analytics['predictive']['grade_analytics'] ?? []));
  $jsRooms = array_values(array_map(fn($g) => $g['active_rooms'] ?? 1, $analytics['descriptive']['grade_breakdown'] ?? []));
  $jsHistYears = $analytics['predictive']['historical_years'] ?? [];
  $jsHistSeries = $analytics['predictive']['historical_series'] ?? [];
  $jsCurrentYearLabel = str_replace('S.Y. ', '', $analytics['predictive']['school_years']['current'] ?? '2026–27');
  $jsForwardYears = [
      str_replace('S.Y. ', '', $analytics['predictive']['school_years']['year_1'] ?? '2027–28'),
      str_replace('S.Y. ', '', $analytics['predictive']['school_years']['year_2'] ?? '2028–29'),
      str_replace('S.Y. ', '', $analytics['predictive']['school_years']['year_3'] ?? '2029–30'),
  ];
  $jsYears = [
      str_replace('S.Y. ', '', $analytics['predictive']['school_years']['previous'] ?? '2025–26'),
      $jsCurrentYearLabel,
      $jsForwardYears[0],
      $jsForwardYears[1],
      $jsForwardYears[2],
  ];
@endphp

<script>
document.addEventListener('DOMContentLoaded', function() {
  const $ = s => document.querySelector(s);
  const $$ = s => document.querySelectorAll(s);

  /* ================= DATA MATRICES ================= */
  const GR = {!! json_encode($jsGrades) !!};
  const GS = ['K','G1','G2','G3','G4','G5','G6'];
  const COL = ['#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#07095a'];

  const PREV = {!! json_encode($jsPrev) !!};
  const CUR  = {!! json_encode($jsCur) !!};
  const Y1   = {!! json_encode($jsY1) !!};
  const Y2   = {!! json_encode($jsY2) !!};
  const Y3   = {!! json_encode($jsY3) !!};
  const ERR  = {!! json_encode($jsErr) !!};
  const ROOMS_LIST = {!! json_encode($jsRooms) !!};
  const CAP0 = {{ $capacity }};
  const YL = {!! json_encode($jsYears) !!};

  const HIST_YEARS = {!! json_encode($jsHistYears) !!};
  const HIST_SERIES = {!! json_encode($jsHistSeries) !!};
  const CUR_YEAR_LABEL = {!! json_encode($jsCurrentYearLabel) !!};
  const FORWARD_YEARS = {!! json_encode($jsForwardYears) !!};
  let activeHistoryRange = '1';

  /* ================= 1. ADMISSIONS PIPELINE (FUNNEL) ================= */
  const regCount = {{ $totalRegistered }};
  const pendCount = {{ $pending }};
  const enrCount = {{ $enrolled }};
  const dropCount = {{ $dropped }};
  const transCount = {{ $transferred ?? 0 }};

  const pendPct = regCount > 0 ? ((pendCount / regCount) * 100).toFixed(1) : '0';
  const enrPct  = regCount > 0 ? ((enrCount  / regCount) * 100).toFixed(1) : '0';
  const dropPct = regCount > 0 ? ((dropCount / regCount) * 100).toFixed(1) : '0';
  const transPct = regCount > 0 ? ((transCount / regCount) * 100).toFixed(1) : '0';

  const C = 2 * Math.PI * 55; // circumference
  let funnelCircles = '';
  let currentOffset = 0;

  const funnelSegments = [
    { label: 'Officially Enrolled', count: enrCount,  pct: enrPct,  color: '#059669' },
    { label: 'Pending Verification', count: pendCount, pct: pendPct, color: '#f59e0b' },
    { label: 'Dropped / Withdrawn', count: dropCount, pct: dropPct, color: '#cf0707' },
    { label: 'Transferred Out', count: transCount, pct: transPct, color: '#2563eb' }
  ].filter(s => s.count > 0);

  if (regCount === 0 || funnelSegments.length === 0) {
    funnelCircles = `<circle cx="70" cy="70" r="55" fill="none" stroke="#e2e8f0" stroke-width="22"/>`;
  } else {
    funnelSegments.forEach(seg => {
      const segPct = (seg.count / regCount);
      const dashLen = segPct * C;
      const gap = funnelSegments.length > 1 ? 2 : 0;
      const visibleDash = Math.max(0, dashLen - gap);
      const remaining = C - visibleDash;

      funnelCircles += `<circle cx="70" cy="70" r="55" fill="none" stroke="${seg.color}" stroke-width="22" stroke-dasharray="${visibleDash.toFixed(2)} ${remaining.toFixed(2)}" stroke-dashoffset="${(-currentOffset).toFixed(2)}"/>`;
      currentOffset += dashLen;
    });
  }

  const funnelWrap = $('#funnelContainer');
  if (funnelWrap) {
    funnelWrap.innerHTML = `
      <div class="donut-layout">
        <div class="donut-circle-wrap">
          <svg viewBox="0 0 140 140">
            ${funnelCircles}
          </svg>
          <div class="donut-center-info">
            <span class="donut-center-num">${regCount}</span>
            <span class="donut-center-label">Pupils</span>
          </div>
        </div>
        <div class="donut-legend-list">
          <div class="donut-legend-item">
            <span class="donut-legend-label">
              <span class="donut-legend-dot" style="background:#059669;"></span>
              <span>Enrolled</span>
            </span>
            <span class="donut-legend-val">${enrCount} (${enrPct}%)</span>
          </div>
          <div class="donut-legend-item">
            <span class="donut-legend-label">
              <span class="donut-legend-dot" style="background:#f59e0b;"></span>
              <span>Pending</span>
            </span>
            <span class="donut-legend-val">${pendCount} (${pendPct}%)</span>
          </div>
          <div class="donut-legend-item">
            <span class="donut-legend-label">
              <span class="donut-legend-dot" style="background:#cf0707;"></span>
              <span>Dropped</span>
            </span>
            <span class="donut-legend-val">${dropCount} (${dropPct}%)</span>
          </div>
          <div class="donut-legend-item">
            <span class="donut-legend-label">
              <span class="donut-legend-dot" style="background:#2563eb;"></span>
              <span>Transferred</span>
            </span>
            <span class="donut-legend-val">${transCount} (${transPct}%)</span>
          </div>
        </div>
      </div>
      <div style="margin-top: 14px; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; font-size: 0.78rem;">
        <span style="color: #475569; font-weight: 700;">Digital Portal Adoption:</span>
        <span style="font-weight: 800; color: #07095a; background: #ffffff; padding: 2px 10px; border-radius: 999px; border: 1px solid #cbd5e1;">
          {{ $portalActivatedCount }} / {{ $totalRegistered }} ({{ $portalAdoptionRate }}%)
        </span>
      </div>
    `;

    if (window.lucide) {
      lucide.createIcons();
    }
  }

  /* ================= 2. GRADE INTAKE & RECENT ROSTER ================= */
  @php
    $intakeRows = [];
    $maxIntake = 1;
    foreach(['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $gName) {
        $gItem = $gradeIntake[$gName] ?? ['grade' => $gName, 'total' => 0, 'enrolled_count' => 0, 'pending_count' => 0];
        if ($gItem['total'] > $maxIntake) $maxIntake = $gItem['total'];
        $intakeRows[] = [
            'grade' => $gName,
            'total' => (int) $gItem['total'],
            'enrolled' => (int) $gItem['enrolled_count'],
            'pending' => (int) $gItem['pending_count']
        ];
    }
  @endphp
  const intakeRows = @json($intakeRows);
  const maxIntakeVal = {{ max(1, $maxIntake) }};

  const intakeWrap = $('#intakeBarsWrap');
  if (intakeWrap) {
    intakeWrap.innerHTML = intakeRows.map(r => {
      const enrW = Math.round((r.enrolled / maxIntakeVal) * 100);
      const pendW = Math.round((r.pending / maxIntakeVal) * 100);
      return `
        <div class="prog-row" style="margin-bottom: 10px;">
          <div class="prog-head" style="font-size: 0.8rem;">
            <span class="prog-label">${r.grade}</span>
            <span class="prog-value">${r.total} Pupils <span style="font-weight:500;color:#64748b;">(${r.enrolled} enr / ${r.pending} pend)</span></span>
          </div>
          <div class="prog-track" style="display:flex;height:8px;">
            <div style="width:${enrW}%;background:#059669;height:100%;"></div>
            <div style="width:${pendW}%;background:#f59e0b;height:100%;"></div>
          </div>
        </div>
      `;
    }).join('') + `
      <div style="display:flex;gap:16px;margin-top:14px;padding-top:10px;border-top:1px solid #f1f5f9;font-size:0.75rem;font-weight:700;">
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;background:#059669;border-radius:2px;display:inline-block;"></i> Enrolled</span>
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;background:#f59e0b;border-radius:2px;display:inline-block;"></i> Pending Verification</span>
      </div>
    `;
  }

  // Recent Roster
  @php
    $recentArr = [];
    foreach($recentEnrollments as $re) {
        $recentArr[] = [
            'name' => $re->last_name . ', ' . $re->first_name,
            'grade' => $re->grade_level ?: 'Kinder',
            'status' => strtoupper($re->enrollment_status ?: 'PENDING')
        ];
    }
  @endphp
  const recentList = @json($recentArr);
  const recentWrap = $('#recentRosterWrap');
  if (recentWrap) {
    if (recentList.length > 0) {
      recentWrap.innerHTML = `
        <div class="clean-table-wrap">
          <table class="clean-table">
            <thead>
              <tr>
                <th>Student Name</th>
                <th>Grade</th>
                <th style="text-align:right;">Status</th>
              </tr>
            </thead>
            <tbody>
              ${recentList.map(r => `
                <tr>
                  <td style="font-weight:700;color:#07095a;">${r.name}</td>
                  <td>${r.grade}</td>
                  <td style="text-align:right;">
                    <span class="status-chip ${r.status === 'ENROLLED' ? 'optimal' : (r.status === 'PENDING' ? 'warning' : 'danger')}">
                      ${r.status}
                    </span>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      `;
    } else {
      recentWrap.innerHTML = `<div class="empty-state"><b>No Recent Registrations</b>Process new learners to view intake.</div>`;
    }
  }

  /* ================= 3. CALIBRATED 6-MONTH REVENUE CHART ================= */
  @php
    $revItems = [];
    $maxRev = 100;
    foreach($revenueTrend as $mKey => $mInfo) {
        if ($mInfo['total'] > $maxRev) $maxRev = $mInfo['total'];
        $revItems[] = [
            'label' => $mInfo['label'],
            'short' => $mInfo['short'],
            'total' => (float) $mInfo['total']
        ];
    }
  @endphp
  const revData = @json($revItems);
  const maxRevVal = {{ max(100, $maxRev) }};

  function renderCalibratedRevChart() {
    const wrap = $('#calibratedRevChart');
    if (!wrap) return;

    const W = 520, H = 190, L = 55, B = 28, T = 15, R = 15;
    const pw = W - L - R, ph = H - T - B;

    // Calibrated Y ticks: 4 levels
    const yTicks = [
      0,
      Math.round(maxRevVal * 0.33),
      Math.round(maxRevVal * 0.66),
      Math.round(maxRevVal)
    ];

    let svg = `<svg viewBox="0 0 ${W} ${H}" class="chart-svg">`;

    // Horizontal gridlines & Y labels
    yTicks.forEach(val => {
      const y = T + ph - (val / maxRevVal) * ph;
      const label = val >= 1000000 ? '₱' + (val/1000000).toFixed(1) + 'M' : (val >= 1000 ? '₱' + Math.round(val/1000) + 'k' : '₱' + val);
      svg += `
        <line x1="${L}" x2="${W - R}" y1="${y}" y2="${y}" stroke="#f1f5f9" stroke-dasharray="4 4" stroke-width="1.2"/>
        <text x="${L - 8}" y="${y + 3.5}" font-size="10" font-weight="600" fill="#94a3b8" text-anchor="end">${label}</text>
      `;
    });

    // Bars
    const n = revData.length;
    const barWidth = Math.min(42, Math.max(24, (pw / n) * 0.55));
    const step = pw / n;

    revData.forEach((d, i) => {
      const cx = L + step * (i + 0.5);
      const barH = Math.max(3, (d.total / maxRevVal) * ph);
      const y = T + ph - barH;
      const x = cx - barWidth / 2;
      const isLatest = (i === n - 1);
      const barColor = isLatest ? '#059669' : '#2563eb';

      svg += `
        <rect x="${x}" y="${y}" width="${barWidth}" height="${barH}" rx="5" fill="${barColor}" class="rev-bar-rect" data-month="${d.label}" data-val="₱${Number(d.total).toLocaleString('en-US', {minimumFractionDigits: 2})}" style="cursor:pointer;transition:opacity 0.2s;"/>
        <text x="${cx}" y="${H - 8}" font-size="11" font-weight="700" fill="#64748b" text-anchor="middle">${d.short}</text>
      `;
    });

    svg += `</svg>`;
    wrap.innerHTML = svg;

    // Attach tooltips
    const tip = $('#revTooltip');
    const chartWrap = $('#revChartWrap');
    if (tip && chartWrap) {
      $$('.rev-bar-rect').forEach(rect => {
        rect.addEventListener('mouseenter', e => {
          const m = rect.dataset.month;
          const v = rect.dataset.val;
          tip.innerHTML = `<strong>${m}</strong><br/>${v}`;
          const bRect = rect.getBoundingClientRect();
          const pRect = chartWrap.getBoundingClientRect();
          tip.style.left = (bRect.left - pRect.left + bRect.width / 2) + 'px';
          tip.style.top = (bRect.top - pRect.top - 8) + 'px';
          tip.classList.add('show');
          rect.style.opacity = '0.8';
        });
        rect.addEventListener('mouseleave', () => {
          tip.classList.remove('show');
          rect.style.opacity = '1';
        });
      });
    }
  }
  renderCalibratedRevChart();

  /* ================= 4. PAYMENT METHOD CHANNELS ================= */
  @php
    $payDonut = [];
    $palette = ['#059669', '#2563eb', '#d97706', '#7c3aed', '#cf0707'];
    $idx = 0;
    foreach($revenueByMethod as $mName => $mAmount) {
        $color = $palette[$idx % count($palette)];
        $payDonut[] = [
            'label' => ucfirst(str_replace('_', ' ', $mName)),
            'val' => (float) $mAmount,
            'color' => $color,
            'formatted' => '₱' . number_format($mAmount, 2)
        ];
        $idx++;
    }
  @endphp
  const payList = @json($payDonut);
  const totalInflows = {{ (float) $totalRevenue }};

  const payDonutWrap = $('#payDonutSvg');
  const payLegendWrap = $('#payLegendList');

  if (payDonutWrap && payLegendWrap) {
    if (payList.length > 0 && totalInflows > 0) {
      let payCircles = '';
      let payOffset = 0;
      payList.forEach(p => {
        const pct = (p.val / totalInflows);
        const dashLen = pct * C;
        const gap = payList.length > 1 ? 2 : 0;
        const visibleDash = Math.max(0, dashLen - gap);
        const remaining = C - visibleDash;

        payCircles += `<circle cx="70" cy="70" r="55" fill="none" stroke="${p.color}" stroke-width="22" stroke-dasharray="${visibleDash.toFixed(2)} ${remaining.toFixed(2)}" stroke-dashoffset="${(-payOffset).toFixed(2)}"/>`;
        payOffset += dashLen;
      });

      payDonutWrap.innerHTML = `<svg viewBox="0 0 140 140">${payCircles}</svg>`;
      payLegendWrap.innerHTML = payList.map(p => {
        const pPct = ((p.val / totalInflows) * 100).toFixed(1);
        return `
          <div class="donut-legend-item">
            <span class="donut-legend-label">
              <span class="donut-legend-dot" style="background:${p.color};"></span>
              <span>${p.label}</span>
            </span>
            <span class="donut-legend-val">${p.formatted} <span style="font-weight:500;color:#64748b;font-size:0.75rem;">(${pPct}%)</span></span>
          </div>
        `;
      }).join('');
    } else {
      payDonutWrap.innerHTML = `<svg viewBox="0 0 140 140"><circle cx="70" cy="70" r="55" fill="none" stroke="#e2e8f0" stroke-width="22"/></svg>`;
      payLegendWrap.innerHTML = `<div class="empty-state" style="padding:10px;"><b>No Inflows Recorded</b>Payment collections will populate here.</div>`;
    }
  }

  /* ================= 5. TIER 1 BASELINE TABLE & ROOMS ================= */
  const t1Table = $('#tier1Table');
  if (t1Table) {
    t1Table.innerHTML = `
      <thead>
        <tr>
          <th>Grade Level</th>
          <th>Rooms</th>
          <th>Census Enrolled</th>
          <th>Capacity</th>
          <th>Utilization</th>
          <th style="text-align:right;">Status</th>
        </tr>
      </thead>
      <tbody>
        ${GR.map((g, i) => {
          const enr = CUR[i] || 0;
          const u = Math.round((enr / CAP0) * 100);
          const st = u >= 100 ? ['OVER-CAPACITY', 'danger'] : (u >= 80 ? ['NEAR CAPACITY', 'warning'] : (u >= 60 ? ['OPTIMAL', 'optimal'] : ['UNDER-ENROLLED', 'info']));
          const rms = ROOMS_LIST[i] || 1;
          return `
            <tr>
              <td style="font-weight:700;color:#07095a;">${g}</td>
              <td>${rms}</td>
              <td><strong>${enr}</strong></td>
              <td>${CAP0}</td>
              <td><strong>${u}%</strong></td>
              <td style="text-align:right;">
                <span class="status-chip ${st[1]}">${st[0]}</span>
              </td>
            </tr>
          `;
        }).join('')}
      </tbody>
    `;
  }

  @php
    $roomsArr = [];
    foreach($analytics['descriptive']['classrooms_inventory'] as $cr) {
        $roomsArr[] = [
            'name' => $cr->name ?: ($cr->room_number ?? 'Room'),
            'grade' => $cr->grade_level ?: 'Multi-Purpose',
            'location' => ($cr->building ?: 'Academic Wing') . ' · ' . ($cr->floor ? $cr->floor . ' Fl' : '1st Fl'),
            'capacity' => $cr->capacity ?: 25
        ];
    }
  @endphp
  const roomsList = @json($roomsArr);
  const roomsGrid = $('#roomsListGrid');
  if (roomsGrid) {
    if (roomsList.length > 0) {
      roomsGrid.innerHTML = roomsList.map(r => `
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font-size:0.8rem;">
          <strong style="color:#07095a;font-size:0.88rem;display:block;">${r.name} · ${r.grade}</strong>
          <span style="color:#64748b;">${r.location} · <b>${r.capacity} seats</b></span>
        </div>
      `).join('');
    } else {
      roomsGrid.innerHTML = `<div class="empty-state" style="grid-column:span 2;"><b>No Classrooms Registered</b>Physical classrooms have not yet been seeded.</div>`;
    }
  }

  /* ================= 6. PREDICTIVE 3-YEAR FORECAST ================= */
  let activeGradeFilter = 'all';

  function getActiveTimeline() {
    let hist;
    if (activeHistoryRange === '0') {
      hist = [];
    } else if (activeHistoryRange === '1') {
      hist = HIST_YEARS.slice(-1);
    } else if (activeHistoryRange === '2') {
      hist = HIST_YEARS.slice(-2);
    } else if (activeHistoryRange === '3') {
      hist = HIST_YEARS.slice(-3);
    } else {
      hist = HIST_YEARS.slice();
    }

    const formattedHist = hist.map(y => y.replace('-', '–'));
    const fullLabels = [...formattedHist, CUR_YEAR_LABEL, ...FORWARD_YEARS];

    const series = GR.map((g, gi) => {
      const histPoints = hist.map(hy => {
        const yearData = HIST_SERIES[hy];
        return (yearData && yearData[g] !== undefined) ? yearData[g] : 0;
      });

      return [
        ...histPoints,
        CUR[gi] || 0,
        Y1[gi] || 0,
        Y2[gi] || 0,
        Y3[gi] || 0
      ];
    });

    return {
      histYears: hist,
      labels: fullLabels,
      series: series
    };
  }

  function drawForecast(mode) {
    const fc = $('#fc');
    if (!fc) return;

    const timeline = getActiveTimeline();
    const currentSeries = timeline.series;
    const currentLabels = timeline.labels;

    const W = 760, H = 300, L = 45, B = 32, T = 15, R = 20;
    const pw = W - L - R, ph = H - T - B;

    const maxValInSeries = Math.max(...currentSeries.flat(), CAP0);
    const max = Math.ceil((maxValInSeries * 1.15) / 5) * 5 || 35;
    const step = max > 50 ? 10 : 5;

    const y = v => T + ph - (v / max) * ph;
    let s = '';

    // Dynamic grid lines & labels
    for (let v = 0; v <= max; v += step) {
      s += `
        <line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" stroke="#f1f5f9" stroke-dasharray="4 4" stroke-width="1.2"/>
        <text x="${L - 8}" y="${y(v) + 3.5}" font-size="10" font-weight="600" fill="#94a3b8" text-anchor="end">${v}</text>
      `;
    }

    const n = currentLabels.length;
    const gx = i => L + pw * (i + 0.5) / n;
    const labelFontSize = n > 6 ? 9.5 : (n > 5 ? 10 : 11);

    currentLabels.forEach((l, i) => {
      let cleanL = l.replace('S.Y. ', '').trim();
      if (n > 6) {
        cleanL = cleanL.replace(/^20(\d{2})[–-]20(\d{2})$/, '$1–$2');
      }
      s += `<text x="${gx(i)}" y="${H - 8}" font-size="${labelFontSize}" font-weight="700" fill="#64748b" text-anchor="middle">S.Y. ${cleanL}</text>`;
    });

    // Ceiling guide line
    s += `
      <line x1="${L}" x2="${W - R}" y1="${y(CAP0)}" y2="${y(CAP0)}" stroke="#cf0707" stroke-dasharray="6 5" stroke-width="1.8"/>
      <text x="${W - R - 6}" y="${y(CAP0) - 6}" font-size="10" font-weight="800" fill="#cf0707" text-anchor="end">Cap Ceiling: ${CAP0} Seats</text>
    `;

    if (mode === 'line') {
      currentSeries.forEach((d, gi) => {
        const gradeName = GR[gi];
        const isDimmed = (activeGradeFilter !== 'all' && activeGradeFilter !== gradeName);
        const c = COL[gi % COL.length];
        const pts = d.map((v, i) => [gx(i), y(v)]);
        const opacity = isDimmed ? '0.15' : '1';
        const strokeW = isDimmed ? '1.5' : '2.8';

        s += `<polyline fill="none" stroke="${c}" stroke-width="${strokeW}" opacity="${opacity}" points="${pts.map(p => p.join(',')).join(' ')}"/>` +
             pts.map(p => `<circle cx="${p[0]}" cy="${p[1]}" r="${isDimmed ? 2 : 3.5}" fill="#fff" stroke="${c}" stroke-width="${isDimmed ? 1 : 2}" opacity="${opacity}"/>`).join('');
      });
    } else {
      const bw = (pw / n - 16) / 7;
      currentSeries.forEach((d, gi) => {
        const gradeName = GR[gi];
        const isDimmed = (activeGradeFilter !== 'all' && activeGradeFilter !== gradeName);
        const c = COL[gi % COL.length];
        const opacity = isDimmed ? '0.15' : '1';

        d.forEach((v, i) => {
          const x = L + pw * i / n + 8 + gi * bw;
          s += `<rect x="${x}" y="${y(v)}" width="${Math.max(1, bw - 1.5)}" height="${Math.max(0, ph - (y(v) - T))}" rx="2" fill="${c}" opacity="${opacity}"/>`;
        });
      });
    }

    fc.innerHTML = s;
  }
  drawForecast('line');

  // Forecast mode switch
  const fModeSwitch = $('#forecastModeSwitch');
  if (fModeSwitch) {
    fModeSwitch.addEventListener('click', e => {
      const b = e.target.closest('button');
      if (!b) return;
      $$('#forecastModeSwitch button').forEach(x => x.classList.toggle('active', x === b));
      drawForecast(b.dataset.m);
    });
  }

  // Forecast history range switch
  const fHistorySwitch = $('#forecastHistorySwitch');
  if (fHistorySwitch) {
    fHistorySwitch.addEventListener('click', e => {
      const b = e.target.closest('button');
      if (!b) return;
      $$('#forecastHistorySwitch button').forEach(x => x.classList.toggle('active', x === b));
      activeHistoryRange = b.dataset.h;
      const activeMode = $('#forecastModeSwitch button.active') ? $('#forecastModeSwitch button.active').dataset.m : 'line';
      drawForecast(activeMode);
      renderMatrixTable();
    });
  }

  // Grade filter buttons
  $$('#forecastGradeFilters button').forEach(btn => {
    btn.addEventListener('click', () => {
      $$('#forecastGradeFilters button').forEach(b => {
        b.classList.remove('active', 'info');
        b.style.background = '#f8fafc';
        b.style.color = '#475569';
      });
      btn.classList.add('active', 'info');
      btn.style.background = '';
      btn.style.color = '';
      activeGradeFilter = btn.dataset.filter;
      const activeMode = $('#forecastModeSwitch button.active') ? $('#forecastModeSwitch button.active').dataset.m : 'line';
      drawForecast(activeMode);
    });
  });

  // Projection Matrix Table
  function renderMatrixTable() {
    const mTable = $('#matrixTable');
    if (!mTable) return;

    const timeline = getActiveTimeline();
    const histYears = timeline.histYears;

    const histThs = histYears.map(hy => {
      const displayYear = hy.replace('-', '–');
      return `<th style="background:#f8fafc;color:#475569;">Past (${displayYear})</th>`;
    }).join('');

    mTable.innerHTML = `
      <thead>
        <tr>
          <th>Grade</th>
          ${histThs}
          <th>Current (${CUR_YEAR_LABEL})</th>
          <th>Yr 1 (${FORWARD_YEARS[0]})</th>
          <th>Yr 2 (${FORWARD_YEARS[1]})</th>
          <th>Yr 3 (${FORWARD_YEARS[2]})</th>
          <th>Change vs Current</th>
          <th>Capacity Status</th>
          <th>Rooms Avail</th>
          <th>Yr 3 Rooms Needed</th>
          <th style="text-align:right;">Room Deficit</th>
        </tr>
      </thead>
      <tbody>
        ${GR.map((g, i) => {
          const y3Val = Y3[i] || 0;
          const curVal = CUR[i] || 0;
          const y1Val = Y1[i] || 0;
          const y2Val = Y2[i] || 0;
          const errVal = (ERR[i] && ERR[i][1]) ? ERR[i][1] : 1;
          const rms = ROOMS_LIST[i] || 1;
          const need = Math.max(1, Math.ceil(y3Val / CAP0));
          const def = Math.max(0, need - rms);
          const ch = y3Val - curVal;
          const near = y3Val >= CAP0;

          const histTds = histYears.map(hy => {
            const hVal = (HIST_SERIES[hy] && HIST_SERIES[hy][g] !== undefined) ? HIST_SERIES[hy][g] : 0;
            return `<td style="color:#64748b;background:#f8fafc;font-weight:600;">${hVal}</td>`;
          }).join('');

          return `
            <tr>
              <td style="font-weight:700;color:#07095a;">${g}</td>
              ${histTds}
              <td><strong>${curVal}</strong></td>
              <td>${y1Val}</td>
              <td>${y2Val}</td>
              <td><strong>${y3Val}</strong> <span style="font-size:0.75rem;color:#94a3b8;">(±${errVal})</span></td>
              <td><strong>${ch >= 0 ? '+' : ''}${ch}</strong></td>
              <td><span class="status-chip ${near ? 'warning' : 'optimal'}">${near ? 'NEAR CAPACITY' : 'OK'}</span></td>
              <td>${rms}</td>
              <td>${need}</td>
              <td style="text-align:right;"><span class="status-chip ${def ? 'danger' : 'optimal'}">${def ? def + ' ROOM' : 'ADEQUATE'}</span></td>
            </tr>
          `;
        }).join('')}
      </tbody>
    `;
  }
  renderMatrixTable();


  /* ================= 8. PRESCRIPTIVE ENGINE ================= */
  @php
    $rawPlans = $analytics['prescriptive'] ?? [];
    $mappedPlans = \App\Http\Controllers\Admin\AnalyticsDashboardController::mapPrescriptiveCardsForDashboard($rawPlans);
    $highSurgeMapped = $mappedPlans['high_surge'];
    $lowEnrollMapped = $mappedPlans['low_enrollment'];
    $defaultPrescriptiveTab = $mappedPlans['default_scenario'];
    $initialAiBrief = $rawPlans['ai_brief'] ?? null;
  @endphp
  let PRESCRIPTIVE_PLANS = {
    surge: @json($highSurgeMapped),
    low: @json($lowEnrollMapped)
  };
  let CURRENT_PRESCRIPTIVE_SCENARIO = @json($defaultPrescriptiveTab);
  let CURRENT_AI_BRIEF = @json($initialAiBrief);
  let aiBriefAutoRequested = false;

  const AI_BRIEF_CONFIG = {
    endpoint: @json(route('admin.analytics.prescriptive.ai-brief')),
    csrf: @json(csrf_token()),
    schoolYearId: @json($selectedSchoolYear?->id),
    growthRate: @json($growthRate ?? null),
    capacity: @json($capacity ?? null)
  };

  function escHtml(v) {
    return String(v ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderAiBrief(brief, loading = false) {
    const container = $('#aiExecutiveBriefCard');
    if (!container) return;
    const isGemini = brief && brief.source === 'gemini';
    const isUnavailable = brief && brief.status === 'unavailable';
    const pillClass = isGemini ? 'gemini' : 'fallback';
    const pillLabel = isGemini
      ? `Gemini AI + Verified SIS Telemetry (${brief.model_used || 'Gemini'})`
      : (loading ? 'Synthesizing Gemini AI Strategy Brief...' : 'Verified Rule Engine + Live SIS Telemetry');

    const btnLabel = loading
      ? 'Generating...'
      : (isGemini ? 'Refresh AI Brief' : 'Generate Gemini AI Brief');

    const priorities = (brief && Array.isArray(brief.top_priorities)) ? brief.top_priorities : [];

    container.innerHTML = `
      <div class="ai-brief-head">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span class="ai-source-pill ${pillClass}">${escHtml(pillLabel)}</span>
          ${(brief && brief.generated_at && isGemini) ? `<span style="font-size:0.72rem;color:#64748b;">Grounded snapshot · Zero PII transmitted</span>` : ''}
        </div>
        ${!isUnavailable ? `<button type="button" class="ai-refresh-btn" id="btnRefreshAiBrief" ${loading ? 'disabled' : ''}>${escHtml(btnLabel)}</button>` : ''}
      </div>
      <div style="font-size:0.86rem;font-weight:600;color:#0f172a;line-height:1.55;">
        ${escHtml((brief && brief.executive_brief) || 'Prescriptive insights are synchronized with current campus metrics.')}
      </div>
      ${(brief && brief.confidence_note) ? `<div style="font-size:0.76rem;color:#475569;margin-top:6px;"><strong>Data Confidence:</strong> ${escHtml(brief.confidence_note)}</div>` : ''}
      ${priorities.length > 0 ? `<ul class="ai-priorities-list">${priorities.map(item => `<li>${escHtml(item)}</li>`).join('')}</ul>` : ''}
    `;

    const refreshBtn = $('#btnRefreshAiBrief');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', () => fetchGeminiPrescriptiveBrief(true));
    }
  }

  async function fetchGeminiPrescriptiveBrief(forceRefresh = false) {
    renderAiBrief(CURRENT_AI_BRIEF, true);
    try {
      const resp = await fetch(AI_BRIEF_CONFIG.endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': AI_BRIEF_CONFIG.csrf
        },
        body: JSON.stringify({
          school_year_id: AI_BRIEF_CONFIG.schoolYearId,
          growth_rate: AI_BRIEF_CONFIG.growthRate,
          capacity: AI_BRIEF_CONFIG.capacity,
          force_refresh: forceRefresh ? 1 : 0
        })
      });
      if (!resp.ok) {
        renderAiBrief(CURRENT_AI_BRIEF, false);
        return;
      }
      const data = await resp.json();
      if (data && data.ai_brief) {
        CURRENT_AI_BRIEF = data.ai_brief;
        PRESCRIPTIVE_PLANS = {
          surge: data.high_surge || PRESCRIPTIVE_PLANS.surge,
          low: data.low_enrollment || PRESCRIPTIVE_PLANS.low
        };
        renderAiBrief(CURRENT_AI_BRIEF, false);
        renderPrescriptivePlans(CURRENT_PRESCRIPTIVE_SCENARIO);
      } else {
        renderAiBrief(CURRENT_AI_BRIEF, false);
      }
    } catch (err) {
      renderAiBrief(CURRENT_AI_BRIEF, false);
    }
  }

  function renderPrescriptivePlans(k) {
    CURRENT_PRESCRIPTIVE_SCENARIO = k;
    const target = $('#prescriptivePlansGrid');
    if (!target) return;
    const items = PRESCRIPTIVE_PLANS[k] || [];
    if (items.length > 0) {
      target.innerHTML = items.map(p => `
        <div class="action-card ${escHtml(p.priority_class)}">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
              <div>
                <span class="status-chip ${escHtml(p.chip_class)}">${escHtml(p.tag)}</span>
                ${p.ai_enhanced ? `<span class="ai-enhanced-tag">Gemini Refined</span>` : ''}
              </div>
              <span style="font-size:0.75rem;font-weight:800;color:#07095a;">${escHtml(p.scope)}</span>
            </div>
            <h4 style="font-size:1.05rem;font-weight:800;color:#07095a;margin:6px 0;">${escHtml(p.title)}</h4>
            ${(p.evidence && p.evidence.length) ? `<div class="evidence-pills">${p.evidence.map(ev => `<span class="evidence-pill">${escHtml(ev)}</span>`).join('')}</div>` : ''}
            <p style="font-size:0.82rem;color:#475569;line-height:1.5;margin-bottom:10px;">${escHtml(p.body)}</p>
            <strong style="font-size:0.78rem;color:#07095a;display:block;margin-bottom:4px;">Recommended Action Items:</strong>
            <ul class="action-steps">
              ${(p.steps || []).map(s => `<li>${escHtml(s)}</li>`).join('')}
            </ul>
            ${(p.ctas && p.ctas.length) ? `<div class="cta-row">${p.ctas.map(c => `<a href="${escHtml(c.url)}" class="cta-pill-btn">${escHtml(c.label)} &rarr;</a>`).join('')}</div>` : ''}
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #f1f5f9;padding-top:10px;font-size:0.78rem;gap:8px;">
            <span style="color:#64748b;">${escHtml(p.foot[0])}:</span>
            <strong style="color:#07095a;text-align:right;">${escHtml(p.foot[1])}</strong>
          </div>
        </div>
      `).join('');
    } else {
      target.innerHTML = `<div class="empty-state" style="grid-column:span 2;"><b>No Strategic Actions in Category</b>All facilities operating within nominal parameters.</div>`;
    }
  }
  renderAiBrief(CURRENT_AI_BRIEF, false);
  renderPrescriptivePlans(CURRENT_PRESCRIPTIVE_SCENARIO);

  const pSwitch = $('#prescriptiveScenarioSwitch');
  if (pSwitch) {
    $$('#prescriptiveScenarioSwitch button').forEach(x => x.classList.toggle('active', x.dataset.s === CURRENT_PRESCRIPTIVE_SCENARIO));
    pSwitch.addEventListener('click', e => {
      const b = e.target.closest('button');
      if (!b) return;
      $$('#prescriptiveScenarioSwitch button').forEach(x => x.classList.toggle('active', x === b));
      renderPrescriptivePlans(b.dataset.s);
    });
  }

  /* ================= 9. GLOBAL TAB ROUTING ================= */
  const tabBtns = $$('.tab-btn'), panels = $$('.tier-panel');
  function switchGlobalTab(id) {
    tabBtns.forEach(b => b.classList.toggle('active', b.dataset.tab === id));
    panels.forEach(p => p.classList.toggle('active', p.id === id));
    if (history.replaceState) {
      history.replaceState(null, '', '#' + id);
    }
    if (id === 'predictive') {
      setTimeout(() => {
        const m = $('#forecastModeSwitch button.active') ? $('#forecastModeSwitch button.active').dataset.m : 'line';
        drawForecast(m);
      }, 50);
    }
    if (id === 'prescriptive' && !aiBriefAutoRequested && CURRENT_AI_BRIEF && CURRENT_AI_BRIEF.status === 'cold') {
      aiBriefAutoRequested = true;
      fetchGeminiPrescriptiveBrief(false);
    }
  }
  tabBtns.forEach(b => b.addEventListener('click', () => switchGlobalTab(b.dataset.tab)));
  const initialHash = location.hash.slice(1);
  if (['descriptive', 'predictive', 'prescriptive'].includes(initialHash)) {
    switchGlobalTab(initialHash);
  }

  // Initialize Lucide icons
  if (window.lucide) {
    lucide.createIcons();
  }
});

/* Helper functions for segmented views */
function switchIntakeView(v) {
  const isIntake = (v === 'intake');
  document.getElementById('intakeViewContainer').style.display = isIntake ? 'block' : 'none';
  document.getElementById('recentViewContainer').style.display = isIntake ? 'none' : 'block';
  document.getElementById('btnShowIntake').classList.toggle('active', isIntake);
  document.getElementById('btnShowRecent').classList.toggle('active', !isIntake);
  document.getElementById('intakeCardTitle').textContent = isIntake ? 'Intake by Grade Level' : 'Recent Registrations';
  document.getElementById('intakeCardSub').textContent = isIntake ? 'Enrolled vs pending per elementary grade' : 'Latest applicants processed in portal';
}

function switchFacilityView(v) {
  const isBaseline = (v === 'baseline');
  document.getElementById('facilityBaselineView').style.display = isBaseline ? 'block' : 'none';
  document.getElementById('facilityRoomsView').style.display = isBaseline ? 'none' : 'block';
  document.getElementById('btnShowBaseline').classList.toggle('active', isBaseline);
  document.getElementById('btnShowRooms').classList.toggle('active', !isBaseline);
}
</script>
@endsection
