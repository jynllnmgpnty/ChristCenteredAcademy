@extends('layouts.dashboard')

@section('title', 'System Settings & Disaster Recovery - Admin')
@section('page_title', 'System Settings & Disaster Recovery')

@section('content')
<style>
    /* ─── Settings Header & Hero ─── */
    .settings-hero {
        background: linear-gradient(135deg, #07095a 0%, #141b7a 60%, #0d1257 100%);
        border-radius: 20px;
        padding: 28px 32px;
        color: #ffffff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(7, 9, 90, 0.15);
    }
    .settings-hero::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -40px;
        width: 240px;
        height: 240px;
        background: radial-gradient(circle, rgba(255, 222, 27, 0.15) 0%, rgba(255, 222, 27, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .settings-hero-content {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }
    .settings-hero-title {
        font-family: var(--font-heading, inherit);
        font-size: clamp(1.4rem, 2.5vw, 1.85rem);
        font-weight: 800;
        color: #ffffff !important;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.25);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .settings-hero-subtitle {
        color: #ffde1b !important;
        font-size: 0.92rem;
        font-weight: 600;
        margin-top: 6px;
        max-width: 650px;
        line-height: 1.5;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }

    /* ─── Navigation Tabs ─── */
    .settings-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 24px;
        overflow-x: auto;
        padding-bottom: 2px;
    }
    .settings-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 20px;
        font-size: 0.92rem;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .settings-tab-btn:hover {
        color: #07095a;
        background: rgba(7, 9, 90, 0.03);
        border-radius: 8px 8px 0 0;
    }
    .settings-tab-btn.active {
        color: #07095a;
        border-bottom-color: #b8922e;
        background: #ffffff;
    }

    /* ─── Stat Cards ─── */
    .stat-metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .stat-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
    }
    .stat-metric-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .stat-metric-icon.navy { background: #eff6ff; color: #07095a; }
    .stat-metric-icon.gold { background: #fefce8; color: #b45309; }
    .stat-metric-icon.emerald { background: #ecfdf5; color: #047857; }
    .stat-metric-icon.purple { background: #f3e8ff; color: #7e22ce; }
    .stat-metric-val {
        font-family: var(--font-heading, inherit);
        font-size: 1.55rem;
        font-weight: 800;
        color: #07095a;
        line-height: 1.1;
    }
    .stat-metric-label {
        font-size: 0.75rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-top: 4px;
    }

    /* ─── Main Action Bar & Tables ─── */
    .backup-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);
        overflow: hidden;
        margin-bottom: 24px;
    }
    .backup-panel-header {
        padding: 20px 24px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .backup-panel-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    .backup-panel-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* ─── Buttons ─── */
    .btn-cca-primary {
        background: linear-gradient(135deg, #07095a 0%, #151a88 100%);
        color: #ffffff;
        border: none;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.88rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .btn-cca-primary:hover {
        background: linear-gradient(135deg, #0a0d75 0%, #1c22aa 100%);
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    /* ─── Hero Action Buttons with Soft White Shadows ─── */
    .settings-hero .btn-cca-primary,
    .settings-hero-btn {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.18) 0%, rgba(255, 255, 255, 0.08) 100%) !important;
        color: #ffffff !important;
        border: 1.5px solid rgba(255, 255, 255, 0.45) !important;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 11px 22px;
        border-radius: 12px;
        font-weight: 800;
        font-size: 0.9rem;
        letter-spacing: 0.01em;
        box-shadow: 0 4px 20px rgba(255, 255, 255, 0.28), 0 2px 6px rgba(0, 0, 0, 0.2), inset 0 1px 1px rgba(255, 255, 255, 0.45);
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .settings-hero .btn-cca-primary:hover,
    .settings-hero-btn:hover {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.16) 100%) !important;
        border-color: rgba(255, 255, 255, 0.8) !important;
        color: #ffffff !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 28px rgba(255, 255, 255, 0.45), 0 3px 10px rgba(0, 0, 0, 0.25), inset 0 1px 2px rgba(255, 255, 255, 0.65);
    }
    .settings-hero .btn-cca-primary:active,
    .settings-hero-btn:active {
        transform: translateY(0);
        box-shadow: 0 2px 10px rgba(255, 255, 255, 0.25), 0 1px 4px rgba(0, 0, 0, 0.2);
    }
    .btn-cca-secondary {
        background: #f8fafc;
        color: #07095a;
        border: 1px solid #cbd5e1;
        padding: 9px 16px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.88rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .btn-cca-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .btn-cca-danger {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
        padding: 7px 12px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .btn-cca-danger:hover {
        background: #fecaca;
        color: #991b1b;
    }

    /* ─── Table Styling ─── */
    .backup-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }
    .backup-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 0.72rem;
        letter-spacing: 0.05em;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .backup-table td {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .backup-table tbody tr:hover {
        background: #fdfdfd;
    }

    /* Badges */
    .badge-scope {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .badge-scope.db {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .badge-scope.full {
        background: #f3e8ff;
        color: #7e22ce;
        border: 1px solid #e9d5ff;
    }

    /* Modal Backdrop & Container */
    .cca-modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(7, 9, 90, 0.6);
        backdrop-filter: blur(4px);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .cca-modal-backdrop.open {
        display: flex;
    }
    .cca-modal-box {
        background: #ffffff;
        border-radius: 20px;
        width: 100%;
        max-width: 540px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        animation: modalScaleIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes modalScaleIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    .cca-modal-header {
        padding: 22px 26px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cca-modal-header.danger {
        background: linear-gradient(135deg, #7f1d1d, #991b1b);
        color: #ffffff;
    }
    .cca-modal-title {
        font-size: 1.15rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .cca-modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: inherit;
        opacity: 0.7;
    }
    .cca-modal-close:hover { opacity: 1; }
    .cca-modal-body {
        padding: 24px 26px;
    }
    .cca-modal-footer {
        padding: 18px 26px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
    }

    /* Diagnostics Grid */
    .diag-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 16px;
    }
    .diag-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .diag-key {
        font-size: 0.82rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .diag-val {
        font-size: 0.92rem;
        font-weight: 800;
        color: #07095a;
        font-family: monospace;
    }

    /* ─── Two-Factor Authentication & Devices ─── */
    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 700;
    }
    .status-pill.active {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
    }
    .status-pill.inactive {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .twofa-info-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #07095a;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
        font-size: 0.86rem;
        color: #334155;
        line-height: 1.5;
    }
    .device-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 24px;
    }
    .device-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        background: #fcfdfe;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        transition: all 0.2s ease;
    }
    .device-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }
    .device-item-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .device-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #eef2ff;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .device-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: #0f172a;
        margin-bottom: 2px;
    }
    .device-meta {
        font-size: 0.78rem;
        color: #64748b;
    }
    .btn-register-2fa {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: #07095a;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.9rem;
        padding: 12px 24px;
        border-radius: 12px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);
    }
    .btn-register-2fa:hover {
        background: #143a91;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(7, 9, 90, 0.2);
    }
    .btn-register-2fa:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .btn-remove-device {
        background: transparent;
        color: #dc2626;
        border: 1px solid #fecaca;
        font-weight: 700;
        font-size: 0.78rem;
        padding: 8px 14px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-remove-device:hover {
        background: #fee2e2;
        border-color: #fca5a5;
    }
    .btn-deactivate-all {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #cbd5e1;
        font-weight: 700;
        font-size: 0.82rem;
        padding: 10px 18px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .btn-deactivate-all:hover {
        background: #fee2e2;
        color: #dc2626;
        border-color: #fca5a5;
    }
    .status-alert-box {
        padding: 14px 18px;
        border-radius: 10px;
        font-size: 0.85rem;
        margin-bottom: 20px;
        display: none;
    }
    .status-alert-box.success {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        display: block;
    }
    .status-alert-box.error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        display: block;
    }
</style>

{{-- Hero Section --}}
<div class="settings-hero">
    <div class="settings-hero-content">
        <div>
            <h1 class="settings-hero-title" style="color: #ffffff !important;">
                <i data-lucide="shield-check" style="width:28px;height:28px;color:#ffde1b;"></i>
                <span style="color: #ffffff !important;">System Settings & Disaster Recovery</span>
            </h1>
            <p class="settings-hero-subtitle">
                Manage automated system backups, on-demand recovery points, server performance diagnostics, and system maintenance utilities for Christ Centered Academy.
            </p>
        </div>
        <div style="display:flex; gap:10px;">
            @if($activeTab === 'security')
                <button type="button" class="btn-cca-primary settings-hero-btn" onclick="document.getElementById('btnRegisterPasskey')?.click();">
                    <i data-lucide="fingerprint" style="width:16px;height:16px;"></i>
                    <span>Register Biometric 2FA</span>
                </button>
            @else
                <button type="button" class="btn-cca-primary settings-hero-btn" onclick="openModal('modalCreateBackup')">
                    <i data-lucide="plus-circle" style="width:16px;height:16px;"></i>
                    <span>Create Backup Now</span>
                </button>
            @endif
        </div>
    </div>
</div>

{{-- Navigation Tabs --}}
<div class="settings-tabs">
    <a href="{{ route('admin.settings.index', ['tab' => 'backup']) }}" class="settings-tab-btn {{ $activeTab === 'backup' ? 'active' : '' }}">
        <i data-lucide="database-backup" style="width:18px;height:18px;"></i>
        Backup & Disaster Recovery
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'diagnostics']) }}" class="settings-tab-btn {{ $activeTab === 'diagnostics' ? 'active' : '' }}">
        <i data-lucide="server" style="width:18px;height:18px;"></i>
        Server & Diagnostics
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'maintenance']) }}" class="settings-tab-btn {{ $activeTab === 'maintenance' ? 'active' : '' }}">
        <i data-lucide="wrench" style="width:18px;height:18px;"></i>
        Maintenance & Cache
    </a>
    <a href="{{ route('admin.settings.index', ['tab' => 'security']) }}" class="settings-tab-btn {{ $activeTab === 'security' ? 'active' : '' }}">
        <i data-lucide="shield-check" style="width:18px;height:18px;"></i>
        Security &amp; 2FA
    </a>
</div>

{{-- TAB 1: Backup & Disaster Recovery --}}
@if($activeTab === 'backup')
    {{-- Top Metric Summary --}}
    <div class="stat-metric-grid">
        <div class="stat-metric-card">
            <div class="stat-metric-icon navy">
                <i data-lucide="archive" style="width:24px;height:24px;"></i>
            </div>
            <div>
                <div class="stat-metric-val">{{ $totalBackupsCount }}</div>
                <div class="stat-metric-label">Total Snapshots</div>
            </div>
        </div>

        <div class="stat-metric-card">
            <div class="stat-metric-icon gold">
                <i data-lucide="hard-drive" style="width:24px;height:24px;"></i>
            </div>
            <div>
                <div class="stat-metric-val">{{ $systemInfo['database_size_formatted'] }}</div>
                <div class="stat-metric-label">Database Size</div>
            </div>
        </div>

        <div class="stat-metric-card">
            <div class="stat-metric-icon emerald">
                <i data-lucide="clock" style="width:24px;height:24px;"></i>
            </div>
            <div>
                <div class="stat-metric-val" style="font-size:1.15rem;">
                    {{ $lastBackup ? $lastBackup->created_at->diffForHumans() : 'None Yet' }}
                </div>
                <div class="stat-metric-label">Last Snapshot Taken</div>
            </div>
        </div>

        <div class="stat-metric-card">
            <div class="stat-metric-icon purple">
                <i data-lucide="calendar-check" style="width:24px;height:24px;"></i>
            </div>
            <div>
                <div class="stat-metric-val" style="font-size:1.15rem; color:#7e22ce;">Daily @ 02:00 AM</div>
                <div class="stat-metric-label">Automated Schedule</div>
            </div>
        </div>
    </div>

    {{-- Main Backups Panel --}}
    <div class="backup-panel">
        <div class="backup-panel-header">
            <h2 class="backup-panel-title">
                <i data-lucide="folder-archive" style="width:20px;height:20px;color:#07095a;"></i>
                Available System Archives & Restore Points
            </h2>
            <div class="backup-panel-actions">
                <button type="button" class="btn-cca-secondary" onclick="openModal('modalUploadBackup')">
                    <i data-lucide="upload-cloud" style="width:16px;height:16px;"></i>
                    Upload External Backup
                </button>
                <form action="{{ route('admin.settings.backups.prune') }}" method="POST" style="display:inline;" onsubmit="return confirm('Prune backups older than {{ config('backup.retention_days', 30) }} days?');">
                    @csrf
                    <button type="submit" class="btn-cca-secondary" title="Prune backups older than 30 days">
                        <i data-lucide="trash-2" style="width:16px;height:16px;"></i>
                        Prune Expired
                    </button>
                </form>
            </div>
        </div>

        @if($backups->isEmpty())
            <div style="padding: 60px 20px; text-align: center; color: #64748b;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; color: #07095a; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i data-lucide="database" style="width: 32px; height: 32px;"></i>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: #07095a; margin-bottom: 6px;">No Backups Found</h3>
                <p style="font-size: 0.88rem; max-width: 440px; margin: 0 auto 20px;">
                    No disaster recovery snapshots have been generated yet. Click below to generate your initial database backup.
                </p>
                <button type="button" class="btn-cca-primary" onclick="openModal('modalCreateBackup')">
                    <i data-lucide="plus-circle" style="width:16px;height:16px;"></i>
                    Create First Snapshot
                </button>
            </div>
        @else
            <div>
                <div class="desktop-table-view" style="overflow-x: auto;">
                    <table class="backup-table">
                        <thead>
                            <tr>
                                <th>Snapshot File & Note</th>
                                <th>Scope</th>
                                <th>Archive Size</th>
                                <th>Created Timestamp</th>
                                <th>Integrity Checksum</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($backups as $b)
                                <tr>
                                    <td>
                                        <div style="font-weight: 800; color: #07095a; display: flex; align-items: center; gap: 8px;">
                                            <i data-lucide="{{ $b->type === 'full' ? 'file-archive' : 'database' }}" style="width: 16px; height: 16px; color: #64748b;"></i>
                                            <span>{{ $b->filename }}</span>
                                        </div>
                                        @if($b->note)
                                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px;">
                                                <i data-lucide="tag" style="width: 12px; height: 12px; display: inline-block; vertical-align: -2px;"></i>
                                                {{ $b->note }}
                                            </div>
                                        @endif
                                        @if($b->restored_at)
                                            <div style="font-size: 0.75rem; color: #047857; font-weight: 700; margin-top: 3px;">
                                                <i data-lucide="check-check" style="width: 12px; height: 12px; display: inline-block; vertical-align: -2px;"></i>
                                                Restored on {{ $b->restored_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($b->type === 'full')
                                            <span class="badge-scope full">
                                                <i data-lucide="package" style="width: 12px; height: 12px;"></i> Full Snapshot
                                            </span>
                                        @else
                                            <span class="badge-scope db">
                                                <i data-lucide="database" style="width: 12px; height: 12px;"></i> Database Only
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span style="font-weight: 700; color: #334155;">{{ $b->formatted_size }}</span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #334155;">{{ $b->created_at->format('M d, Y h:i A') }}</div>
                                        <div style="font-size: 0.75rem; color: #94a3b8;">{{ $b->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td>
                                        @if($b->checksum_sha256)
                                            <code style="font-size: 0.72rem; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #475569;" title="{{ $b->checksum_sha256 }}">
                                                {{ substr($b->checksum_sha256, 0, 10) }}...{{ substr($b->checksum_sha256, -6) }}
                                            </code>
                                        @else
                                            <span style="color: #94a3b8; font-size: 0.78rem;">N/A</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            {{-- Download Button --}}
                                            <a href="{{ route('admin.settings.backups.download', $b->id) }}" class="btn-cca-secondary" style="padding: 6px 10px;" title="Download Archive">
                                                <i data-lucide="download" style="width: 14px; height: 14px;"></i>
                                            </a>

                                            {{-- Restore Button (Strict Super Admin Sudo) --}}
                                            <button type="button" class="btn-cca-danger" style="background:#fef2f2; border-color:#fecaca;" onclick="openRestoreModal('{{ $b->id }}', '{{ $b->filename }}', '{{ $b->formatted_size }}')" title="Restore from this backup">
                                                <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                                                Restore
                                            </button>

                                            {{-- Delete Button --}}
                                            <button type="button" class="btn-cca-secondary" style="padding: 6px 10px; color: #dc2626;" onclick="openDeleteModal('{{ $b->id }}', '{{ $b->filename }}')" title="Delete Backup">
                                                <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view" style="padding: 14px;">
                    @foreach($backups as $b)
                        <div class="portal-card-record">
                            <div class="portal-card-header">
                                <div>
                                    <div class="portal-card-title" style="word-break: break-all;">{{ $b->filename }}</div>
                                    <div class="portal-card-subtitle">{{ $b->created_at->format('M d, Y h:i A') }}</div>
                                </div>
                                @if($b->type === 'full')
                                    <span class="badge-scope full" style="font-size: 0.7rem;">
                                        <i data-lucide="package" style="width: 11px; height: 11px;"></i> Full
                                    </span>
                                @else
                                    <span class="badge-scope db" style="font-size: 0.7rem;">
                                        <i data-lucide="database" style="width: 11px; height: 11px;"></i> DB
                                    </span>
                                @endif
                            </div>
                            <div class="portal-card-body">
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Size:</span>
                                    <span class="portal-card-value font-bold" style="color: #07095a;">{{ $b->formatted_size }}</span>
                                </div>
                                @if($b->checksum_sha256)
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Checksum:</span>
                                    <span class="portal-card-value">
                                        <code style="font-size: 0.72rem; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #475569;">
                                            {{ substr($b->checksum_sha256, 0, 8) }}...{{ substr($b->checksum_sha256, -6) }}
                                        </code>
                                    </span>
                                </div>
                                @endif
                                @if($b->note)
                                <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                    <span class="portal-card-label">Note:</span>
                                    <span class="portal-card-value" style="color: #64748b; font-size: 0.82rem;">{{ $b->note }}</span>
                                </div>
                                @endif
                                @if($b->restored_at)
                                <div class="portal-card-field" style="color: #047857; font-weight: 700; font-size: 0.78rem;">
                                    <i data-lucide="check-check" style="width: 13px; height: 13px; display: inline-block; vertical-align: -2px;"></i>
                                    Restored {{ $b->restored_at->format('M d, Y h:i A') }}
                                </div>
                                @endif
                            </div>
                            <div class="portal-card-actions" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap;">
                                <a href="{{ route('admin.settings.backups.download', $b->id) }}" class="btn-cca-secondary" style="padding: 6px 12px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;" title="Download Archive">
                                    <i data-lucide="download" style="width: 14px; height: 14px;"></i> Download
                                </a>
                                <button type="button" class="btn-cca-danger" style="background:#fef2f2; border-color:#fecaca; font-size: 0.8rem; padding: 6px 12px; display: inline-flex; align-items: center; gap: 4px;" onclick="openRestoreModal('{{ $b->id }}', '{{ $b->filename }}', '{{ $b->formatted_size }}')">
                                    <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> Restore
                                </button>
                                <button type="button" class="btn-cca-secondary" style="padding: 6px 12px; color: #dc2626; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;" onclick="openDeleteModal('{{ $b->id }}', '{{ $b->filename }}')">
                                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Delete
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($backups->hasPages())
                <div style="padding: 16px 20px; border-top: 1px solid #f1f5f9;">
                    {{ $backups->links() }}
                </div>
            @endif
        @endif
    </div>
@endif

{{-- TAB 2: Server Diagnostics & Environment --}}
@if($activeTab === 'diagnostics')
    <div class="backup-panel">
        <div class="backup-panel-header">
            <h2 class="backup-panel-title">
                <i data-lucide="cpu" style="width:20px;height:20px;color:#07095a;"></i>
                Runtime Environment & Diagnostics
            </h2>
        </div>
        <div style="padding: 24px;">
            <div class="diag-grid">
                <div class="diag-item">
                    <span class="diag-key">PHP Version</span>
                    <span class="diag-val">{{ $systemInfo['php_version'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Laravel Framework</span>
                    <span class="diag-val">v{{ $systemInfo['laravel_version'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Operating System</span>
                    <span class="diag-val">{{ $systemInfo['os'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Server Engine</span>
                    <span class="diag-val">{{ $systemInfo['server_software'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Database Engine</span>
                    <span class="diag-val">{{ strtoupper($systemInfo['database_connection']) }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Database Name</span>
                    <span class="diag-val">{{ $systemInfo['database_name'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Database Footprint</span>
                    <span class="diag-val">{{ $systemInfo['database_size_formatted'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Environment</span>
                    <span class="diag-val">{{ strtoupper($systemInfo['environment']) }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Debug Mode</span>
                    <span class="diag-val">{{ $systemInfo['debug_mode'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">System Timezone</span>
                    <span class="diag-val">{{ $systemInfo['timezone'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Cache Store</span>
                    <span class="diag-val">{{ $systemInfo['cache_driver'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Session Driver</span>
                    <span class="diag-val">{{ $systemInfo['session_driver'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">PHP Memory Limit</span>
                    <span class="diag-val">{{ $systemInfo['memory_limit'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Max Execution Time</span>
                    <span class="diag-val">{{ $systemInfo['max_execution_time'] }}</span>
                </div>
                <div class="diag-item">
                    <span class="diag-key">Max Upload Size</span>
                    <span class="diag-val">{{ $systemInfo['upload_max_filesize'] }}</span>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- TAB 3: Maintenance & Cache Flush --}}
@if($activeTab === 'maintenance')
    <div class="backup-panel">
        <div class="backup-panel-header">
            <h2 class="backup-panel-title">
                <i data-lucide="zap" style="width:20px;height:20px;color:#07095a;"></i>
                Application Cache & Optimization Controls
            </h2>
        </div>
        <div style="padding: 24px;">
            <p style="color: #475569; font-size: 0.92rem; line-height: 1.6; margin-bottom: 24px;">
                Clearing application caches flushes compiled views, route caches, configuration bindings, and transient database query caches. Use this if recent configuration updates or permission changes are not reflecting immediately.
            </p>

            <form action="{{ route('admin.settings.clearCache') }}" method="POST">
                @csrf
                <button type="submit" class="btn-cca-primary" style="padding: 12px 24px;">
                    <i data-lucide="refresh-cw" style="width:16px;height:16px;"></i>
                    Flush All System & Route Caches
                </button>
            </form>

            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 32px 0;">

            <h3 style="font-size: 1.05rem; font-weight: 800; color: #07095a; margin-bottom: 12px;">
                Automated Disaster Recovery Scheduling
            </h3>
            <p style="color: #64748b; font-size: 0.88rem; line-height: 1.5;">
                The CCA backup engine runs automatically through the Laravel Task Scheduler:
            </p>
            <ul style="color: #334155; font-size: 0.88rem; line-height: 1.8; margin-left: 20px;">
                <li><strong>Daily Database Dump:</strong> Executes daily at <code>02:00 AM</code>.</li>
                <li><strong>Weekly Full System Snapshot:</strong> Executes every Sunday at <code>03:00 AM</code> (Bundles PostgreSQL (Supabase) database + all student uploads/documents).</li>
                <li><strong>Retention Pruning:</strong> Automatically clears archives older than <code>{{ config('backup.retention_days', 30) }} days</code>, always preserving at least the last 3 snapshots.</li>
            </ul>
        </div>
    </div>
@endif

{{-- TAB 4: Security & Two-Factor Authentication (2FA) --}}
@if($activeTab === 'security')
    {{-- Status Alerts --}}
    @if(session('success'))
        <div class="status-alert-box success" style="display: block;">
            <i data-lucide="check-circle-2" style="width:16px;height:16px;display:inline-block;vertical-align:-2px;margin-right:6px;"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="status-alert-box error" style="display: block;">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;display:inline-block;vertical-align:-2px;margin-right:6px;"></i>
            {{ session('error') }}
        </div>
    @endif
    <div id="jsStatusBox" class="status-alert-box"></div>

    {{-- Admin Identity Card --}}
    <div class="backup-panel" style="margin-bottom: 24px;">
        <div style="padding: 24px 26px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: #07095a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800; border: 2px solid #ffde1b;">
                    {{ strtoupper(substr($user->first_name ?: $user->name, 0, 1)) }}
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #07095a;">
                        {{ $user->first_name ? $user->first_name . ' ' . $user->last_name : $user->name }}
                    </h3>
                    <p style="margin: 4px 0 0 0; font-size: 0.85rem; color: #64748b; display: flex; align-items: center; gap: 8px;">
                        <span class="status-pill active" style="background: rgba(207, 7, 7, 0.1); color: #cf0707; border-color: rgba(207, 7, 7, 0.25);">
                            <i data-lucide="shield" style="width: 12px; height: 12px;"></i>
                            Administrator Portal
                        </span>
                        <span>&bull;</span>
                        <span>{{ $user->email }}</span>
                    </p>
                </div>
            </div>
            <div>
                <a href="{{ route('password.change') }}" class="btn-cca-secondary" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none;">
                    <i data-lucide="key" style="width: 14px; height: 14px;"></i>
                    Change Password
                </a>
            </div>
        </div>
    </div>

    {{-- WebAuthn / Passkeys Card --}}
    <div class="backup-panel" style="margin-bottom: 24px;">
        <div class="backup-panel-header">
            <div>
                <h2 class="backup-panel-title">
                    <i data-lucide="fingerprint" style="width:20px;height:20px;color:#07095a;"></i>
                    Biometric 2FA &amp; Passkeys (Touch ID, Windows Hello, Face ID)
                </h2>
                <p class="backup-panel-subtitle">
                    FIDO2 / WebAuthn passwordless second-factor authentication stored directly inside your hardware's secure enclave.
                </p>
            </div>
            <div>
                @if($webauthnKeys->count() > 0)
                    <span class="status-pill active">
                        <i data-lucide="shield-check" style="width: 14px; height: 14px;"></i>
                        2FA Active ({{ $webauthnKeys->count() }} device{{ $webauthnKeys->count() > 1 ? 's' : '' }})
                    </span>
                @else
                    <span class="status-pill inactive">
                        <i data-lucide="shield-off" style="width: 14px; height: 14px;"></i>
                        2FA Disabled
                    </span>
                @endif
            </div>
        </div>

        <div style="padding: 24px 26px;">
            <div class="twofa-info-box">
                <strong>How does In-Device Biometric 2FA work?</strong><br>
                When activated, after entering your password at admin login, your browser will prompt you to scan your <strong>Fingerprint (Touch ID)</strong>, <strong>Face Recognition (Face ID)</strong>, or enter your <strong>Windows Hello PIN / Security Key</strong> before granting access to the administrative dashboard.
            </div>

            {{-- Registered Devices List --}}
            @if($webauthnKeys->count() > 0)
                <h4 style="font-size: 0.9rem; font-weight: 800; color: #07095a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="laptop" style="width: 16px; height: 16px;"></i>
                    Registered Authenticators
                </h4>
                <div class="device-list">
                    @foreach($webauthnKeys as $key)
                        <div class="device-item">
                            <div class="device-item-left">
                                <div class="device-icon">
                                    <i data-lucide="shield-check" style="width: 22px; height: 22px;"></i>
                                </div>
                                <div>
                                    <div class="device-name">{{ $key->name ?: 'Trusted Device (' . $loop->iteration . ')' }}</div>
                                    <div class="device-meta">
                                        Enrolled on {{ $key->created_at ? $key->created_at->format('M d, Y · h:i A') : 'Recently' }}
                                    </div>
                                </div>
                            </div>
                            <div>
                                <form method="POST" action="{{ route('settings.webauthn.destroy', $key->id) }}" onsubmit="return confirm('Remove this device authenticator from your account?');" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-remove-device">
                                        <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        Remove Device
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Actions --}}
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-top: 14px;">
                <button type="button" id="btnRegisterPasskey" class="btn-register-2fa">
                    <i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i>
                    {{ $webauthnKeys->count() > 0 ? 'Register Another Device' : 'Activate Biometric 2FA On This Device' }}
                </button>

                @if($webauthnKeys->count() > 0)
                    <form method="POST" action="{{ route('settings.webauthn.clear') }}" onsubmit="return confirm('Disable Two-Factor Authentication and remove all registered devices?');" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-deactivate-all">
                            <i data-lucide="shield-alert" style="width: 14px; height: 14px; display:inline-block; vertical-align:-2px; margin-right:4px;"></i>
                            Deactivate 2FA Completely
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Security & Login Safety Guidelines --}}
    <div class="backup-panel">
        <div class="backup-panel-header">
            <h2 class="backup-panel-title">
                <i data-lucide="shield-alert" style="width:20px;height:20px;color:#b8922e;"></i>
                Administrative Security &amp; Safety Guidelines
            </h2>
        </div>
        <div style="padding: 24px 26px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">🔒</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Hardware Integrity</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">Never enroll biometric credentials on shared public or untrusted administrative workstations.</p>
                    </div>
                </div>

                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">📱</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Backup Authenticators</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">We recommend enrolling at least two devices (e.g. your primary laptop and mobile phone) to prevent lockouts during hardware replacement.</p>
                    </div>
                </div>

                <div style="display: flex; gap: 14px;">
                    <div style="color: #07095a; font-size: 1.2rem; flex-shrink: 0;">🔑</div>
                    <div>
                        <strong style="color: #0f172a; font-size: 0.9rem; display:block; margin-bottom: 4px;">Password Protection</strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.5;">Always combine physical biometric factors with a unique, high-entropy password of at least 12 characters.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- WebAuthn Client-Side Handshake Script --}}
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const registerBtn = document.getElementById('btnRegisterPasskey');
        const statusBox = document.getElementById('jsStatusBox');

        function showStatus(message, isSuccess = true) {
            if (!statusBox) return;
            statusBox.className = 'status-alert-box ' + (isSuccess ? 'success' : 'error');
            statusBox.style.display = 'block';
            statusBox.innerHTML = (isSuccess ? '✓ ' : '⚠ ') + message;
            statusBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        // Helper: Buffer <-> Base64
        function bufferToBase64(buffer) {
            let binary = '';
            const bytes = new Uint8Array(buffer);
            const len = bytes.byteLength;
            for (let i = 0; i < len; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return window.btoa(binary)
                .replace(/\+/g, '-')
                .replace(/\//g, '_')
                .replace(/=+$/, '');
        }

        function base64ToBuffer(base64) {
            if (!base64) return new ArrayBuffer(0);
            if (base64 instanceof ArrayBuffer) return base64;
            if (ArrayBuffer.isView(base64)) return base64.buffer;
            let str = String(base64).replace(/-/g, '+').replace(/_/g, '/');
            while (str.length % 4) {
                str += '=';
            }
            const binary = window.atob(str);
            const bytes = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            return bytes.buffer;
        }

        if (registerBtn) {
            registerBtn.addEventListener('click', async function() {
                if (!window.PublicKeyCredential) {
                    showStatus('Your current web browser does not support WebAuthn biometric security.', false);
                    return;
                }

                try {
                    const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
                    if (!available) {
                        showStatus('No in-device biometric sensor (Touch ID, Face ID, or Windows Hello PIN) was detected on this hardware.', false);
                        return;
                    }
                } catch (e) {
                    console.warn('Platform authenticator check error:', e);
                }

                const deviceNickname = prompt(
                    'Enter a nickname for this device (e.g., MacBook Touch ID, Work Laptop Windows Hello, iPhone Face ID):',
                    'My Admin Workstation'
                );

                if (deviceNickname === null) {
                    return;
                }

                registerBtn.disabled = true;
                registerBtn.innerHTML = '<i data-lucide="loader-2" class="animate-spin" style="width:18px;height:18px;"></i> Waiting for biometric scan...';
                if (window.lucide) lucide.createIcons();

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                    const optionsRes = await fetch('{{ route("webauthn.store.options") }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });

                    if (!optionsRes.ok) {
                        let errDetail = 'Failed to obtain authentication challenge from server.';
                        try {
                            const errJson = await optionsRes.json();
                            if (errJson.message) errDetail = errJson.message;
                        } catch (_) {}
                        throw new Error(errDetail);
                    }

                    const resJson = await optionsRes.json();
                    const options = resJson.publicKey ? resJson.publicKey : resJson;

                    if (options.challenge) {
                        options.challenge = base64ToBuffer(options.challenge);
                    }
                    if (options.user && options.user.id) {
                        options.user.id = base64ToBuffer(options.user.id);
                    }

                    if (options.excludeCredentials) {
                        options.excludeCredentials = options.excludeCredentials.map(cred => {
                            cred.id = base64ToBuffer(cred.id);
                            return cred;
                        });
                    }

                    options.authenticatorSelection = options.authenticatorSelection || {};
                    options.authenticatorSelection.authenticatorAttachment = 'platform';
                    options.authenticatorSelection.userVerification = 'required';
                    options.authenticatorSelection.residentKey = 'preferred';
                    options.attestation = 'none';

                    const credential = await navigator.credentials.create({
                        publicKey: options
                    });

                    if (!credential) {
                        throw new Error('Biometric registration was cancelled or timed out.');
                    }

                    let transports = [];
                    if (credential.response && typeof credential.response.getTransports === 'function') {
                        try {
                            transports = credential.response.getTransports() || [];
                        } catch (_) {}
                    }

                    const credentialPayload = {
                        id: credential.id,
                        type: credential.type,
                        rawId: bufferToBase64(credential.rawId),
                        response: {
                            clientDataJSON: bufferToBase64(credential.response.clientDataJSON),
                            attestationObject: bufferToBase64(credential.response.attestationObject),
                            transports: transports
                        },
                        name: deviceNickname.trim() || 'My Admin Workstation'
                    };

                    const storeRes = await fetch('{{ route("webauthn.store") }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(credentialPayload)
                    });

                    if (storeRes.ok) {
                        showStatus('Biometric device registered successfully! Reloading...', true);
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        const errData = await storeRes.json().catch(() => ({}));
                        let errorMsg = 'Failed to verify and store biometric authenticator.';
                        if (errData.message) {
                            errorMsg = errData.message;
                        }
                        if (errData.errors) {
                            const errorList = Object.values(errData.errors).flat().join(' ');
                            if (errorList) errorMsg = errorList;
                        }
                        throw new Error(errorMsg);
                    }
                } catch (err) {
                    console.error('WebAuthn Error:', err);
                    showStatus(err.message || 'Biometric authentication was cancelled or could not be completed.', false);
                    registerBtn.disabled = false;
                    registerBtn.innerHTML = '<i data-lucide="plus-circle" style="width:18px;height:18px;"></i> Try Again';
                    if (window.lucide) lucide.createIcons();
                }
            });
        }
    });
    </script>
@endif

{{-- MODAL: Create Backup Now --}}
<div class="cca-modal-backdrop" id="modalCreateBackup">
    <div class="cca-modal-box">
        <div class="cca-modal-header">
            <h3 class="cca-modal-title">
                <i data-lucide="database-backup" style="width:20px;height:20px;color:#07095a;"></i>
                Generate Disaster Recovery Snapshot
            </h3>
            <button type="button" class="cca-modal-close" onclick="closeModal('modalCreateBackup')">&times;</button>
        </div>
        <form action="{{ route('admin.settings.backups.create') }}" method="POST">
            @csrf
            <div class="cca-modal-body">
                <div style="margin-bottom: 20px;">
                    <label style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 8px;">
                        Select Backup Scope
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label style="border: 2px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer; display: flex; flex-direction: column; gap: 6px;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span style="font-weight: 800; color: #07095a; font-size: 0.92rem;">Database Only</span>
                                <input type="radio" name="type" value="database" checked>
                            </div>
                            <span style="font-size: 0.78rem; color: #64748b;">Fast compressed SQL snapshot (.sql.gz) of all SIS tables, grades, and ledgers.</span>
                        </label>

                        <label style="border: 2px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer; display: flex; flex-direction: column; gap: 6px;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span style="font-weight: 800; color: #7e22ce; font-size: 0.92rem;">Full Snapshot</span>
                                <input type="radio" name="type" value="full">
                            </div>
                            <span style="font-size: 0.78rem; color: #64748b;">Bundles database dump + all student ID photos, avatars, and documents (.zip).</span>
                        </label>
                    </div>
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="backup_note" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 6px;">
                        Administrative Label / Note (Optional)
                    </label>
                    <input type="text" id="backup_note" name="note" placeholder="e.g. Prior to 2026 Q2 Final Encodings" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem;">
                </div>
            </div>
            <div class="cca-modal-footer">
                <button type="button" class="btn-cca-secondary" onclick="closeModal('modalCreateBackup')">Cancel</button>
                <button type="submit" class="btn-cca-primary">
                    <i data-lucide="check" style="width:16px;height:16px;"></i>
                    Start Backup Process
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Upload External Backup --}}
<div class="cca-modal-backdrop" id="modalUploadBackup">
    <div class="cca-modal-box">
        <div class="cca-modal-header">
            <h3 class="cca-modal-title">
                <i data-lucide="upload-cloud" style="width:20px;height:20px;color:#07095a;"></i>
                Upload External Backup Archive
            </h3>
            <button type="button" class="cca-modal-close" onclick="closeModal('modalUploadBackup')">&times;</button>
        </div>
        <form action="{{ route('admin.settings.backups.upload') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="cca-modal-body">
                <div style="margin-bottom: 20px;">
                    <label for="backup_file" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 8px;">
                        Select Archive File (.sql, .sql.gz, or .zip)
                    </label>
                    <input type="file" id="backup_file" name="backup_file" required accept=".sql,.gz,.zip" style="width: 100%; padding: 10px; border: 1px dashed #94a3b8; border-radius: 10px; font-size: 0.85rem; background: #f8fafc;">
                    <span style="font-size: 0.76rem; color: #64748b; margin-top: 4px; display: block;">Maximum allowed upload size: 500 MB.</span>
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="upload_note" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 6px;">
                        Origin / Archive Note (Optional)
                    </label>
                    <input type="text" id="upload_note" name="note" placeholder="e.g. Restoring from off-site storage drive" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem;">
                </div>
            </div>
            <div class="cca-modal-footer">
                <button type="button" class="btn-cca-secondary" onclick="closeModal('modalUploadBackup')">Cancel</button>
                <button type="submit" class="btn-cca-primary">
                    <i data-lucide="upload" style="width:16px;height:16px;"></i>
                    Upload & Register
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Restore Snapshot (Red Warning / Strict Sudo) --}}
<div class="cca-modal-backdrop" id="modalRestoreBackup">
    <div class="cca-modal-box">
        <div class="cca-modal-header danger">
            <h3 class="cca-modal-title" style="color: #ffffff;">
                <i data-lucide="alert-triangle" style="width:22px;height:22px;"></i>
                Critical Action: Restore System State
            </h3>
            <button type="button" class="cca-modal-close" onclick="closeModal('modalRestoreBackup')">&times;</button>
        </div>
        <form id="formRestoreBackup" action="" method="POST">
            @csrf
            <div class="cca-modal-body">
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                    <div style="font-weight: 800; color: #991b1b; font-size: 0.92rem; margin-bottom: 4px;">
                        Warning: Live Database Will Be Overwritten
                    </div>
                    <p style="font-size: 0.82rem; color: #7f1d1d; line-height: 1.5; margin: 0;">
                        Restoring will replace all current tables with data from snapshot <strong id="restoreModalFilename"></strong> (<span id="restoreModalSize"></span>). Any entries created since this snapshot was captured will be replaced.
                    </p>
                </div>

                <div style="margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #07095a; font-weight: 700; cursor: pointer;">
                        <input type="checkbox" name="safety_snapshot" value="1" checked>
                        <span>Automatically create pre-restore safety snapshot (Recommended)</span>
                    </label>
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="restore_password" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 6px;">
                        Administrator Sudo Password
                    </label>
                    <input type="password" id="restore_password" name="password" required placeholder="Enter your current login password" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem;">
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="restore_confirmation" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 6px;">
                        Type <code style="color: #dc2626; font-weight: 800;">RESTORE</code> to confirm:
                    </label>
                    <input type="text" id="restore_confirmation" name="confirmation_code" required placeholder="RESTORE" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; font-family: monospace; text-transform: uppercase;">
                </div>
            </div>
            <div class="cca-modal-footer">
                <button type="button" class="btn-cca-secondary" onclick="closeModal('modalRestoreBackup')">Cancel</button>
                <button type="submit" class="btn-cca-danger" style="background:#dc2626; color:#ffffff; border:none; padding:10px 18px;">
                    <i data-lucide="rotate-ccw" style="width:16px;height:16px;"></i>
                    Proceed with Full Restoration
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Delete Backup --}}
<div class="cca-modal-backdrop" id="modalDeleteBackup">
    <div class="cca-modal-box">
        <div class="cca-modal-header" style="background:#fff1f2;">
            <h3 class="cca-modal-title" style="color: #be123c;">
                <i data-lucide="trash-2" style="width:20px;height:20px;"></i>
                Delete Backup Archive
            </h3>
            <button type="button" class="cca-modal-close" onclick="closeModal('modalDeleteBackup')">&times;</button>
        </div>
        <form id="formDeleteBackup" action="" method="POST">
            @csrf
            @method('DELETE')
            <div class="cca-modal-body">
                <p style="font-size: 0.88rem; color: #334155; line-height: 1.5; margin-bottom: 16px;">
                    Are you sure you want to permanently delete <strong id="deleteModalFilename"></strong> from disk? This action cannot be reversed.
                </p>

                <div style="margin-bottom: 12px;">
                    <label for="delete_password" style="font-weight: 700; font-size: 0.85rem; color: #334155; display: block; margin-bottom: 6px;">
                        Confirm with Administrator Password
                    </label>
                    <input type="password" id="delete_password" name="password" required placeholder="Enter password to confirm deletion" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem;">
                </div>
            </div>
            <div class="cca-modal-footer">
                <button type="button" class="btn-cca-secondary" onclick="closeModal('modalDeleteBackup')">Cancel</button>
                <button type="submit" class="btn-cca-danger" style="background:#be123c; color:#ffffff; border:none; padding:10px 18px;">
                    <i data-lucide="trash-2" style="width:16px;height:16px;"></i>
                    Permanently Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.add('open');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.remove('open');
    }

    function openRestoreModal(id, filename, size) {
        document.getElementById('restoreModalFilename').textContent = filename;
        document.getElementById('restoreModalSize').textContent = size;
        document.getElementById('formRestoreBackup').action = `/admin/settings/backups/${id}/restore`;
        openModal('modalRestoreBackup');
    }

    function openDeleteModal(id, filename) {
        document.getElementById('deleteModalFilename').textContent = filename;
        document.getElementById('formDeleteBackup').action = `/admin/settings/backups/${id}`;
        openModal('modalDeleteBackup');
    }

    // Close on backdrop click
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('cca-modal-backdrop')) {
            e.target.classList.remove('open');
        }
    });
</script>
@endsection
